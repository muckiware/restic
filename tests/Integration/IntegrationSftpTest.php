<?php declare(strict_types=1);
/**
 * MuckiRestic
 *
 * @category   Library
 * @package    MuckiRestic
 * @copyright  Copyright (c) 2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace MuckiRestic\Test\Integration;

use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use MuckiRestic\Core\RepairTypes;
use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Entity\Result\ResticResponse\FoundFiles;
use MuckiRestic\Entity\Result\ResticResponse\Snapshot;
use MuckiRestic\Entity\Result\ResticResponse\SnapshotFiles;
use MuckiRestic\Exception\ActionException;
use MuckiRestic\Library\Backup;
use MuckiRestic\Library\Configuration;
use MuckiRestic\Library\Manage;
use MuckiRestic\Library\Restore;
use MuckiRestic\Service\Helper;
use MuckiRestic\Test\TestData;
use MuckiRestic\Test\TestHelper;

/**
 * Runs the SFTP backend of every test binary against the local file system: tests/Fixtures/sftp/ssh
 * is put first in PATH, restic starts it instead of ssh and it hands the session to OpenSSH's sftp-server.
 * Skipped when no sftp-server is installed (Debian/Ubuntu: package openssh-sftp-server).
 */
class IntegrationSftpTest extends TestCase
{
    private const SFTP_SERVER_CANDIDATES = [
        '/usr/lib/openssh/sftp-server',
        '/usr/lib/sftp-server',
        '/usr/libexec/sftp-server',
        '/usr/libexec/openssh/sftp-server',
    ];
    private const SFTP_HOST = 'backup.example.com';
    private const SFTP_PORT = 2222;
    private const SFTP_USER = 'restic-user';
    private const SFTP_PRIVATE_KEY = '/home/restic user/.ssh/id_ed25519';
    private const SFTP_WORK_PATH = './var/testSftp';

    private Backup $backupClient;
    private Manage $manageClient;
    private Restore $restoreClient;

    /**
     * @var array<string,string|false>
     */
    private array $originalEnvironment = [];

    /**
     * @return array<string,array{string}>
     */
    public static function resticBinaryProvider(): array
    {
        return [
            '0.16' => [TestData::RESTIC_TEST_PATH_0_16],
            '0.17' => [TestData::RESTIC_TEST_PATH_0_17],
            '0.18' => [TestData::RESTIC_TEST_PATH_0_18],
            '0.19' => [TestData::RESTIC_TEST_PATH_0_19],
            '0.20' => [TestData::RESTIC_TEST_PATH_0_20],
        ];
    }

    protected function setUp(): void
    {
        $sftpServer = $this->findSftpServer();
        if ($sftpServer === null) {
            $this->markTestSkipped('No sftp-server found, install openssh-sftp-server to run the SFTP integration tests');
        }

        Helper::deleteDirectory(self::SFTP_WORK_PATH);
        Helper::deleteDirectory(TestData::BACKUP_TEST_PATH);
        Helper::deleteDirectory(TestData::RESTORE_TEST_PATH);
        TestHelper::createDirectory(self::SFTP_WORK_PATH);

        $this->setEnvironment('PATH', dirname(__DIR__).'/Fixtures/sftp'.PATH_SEPARATOR.getenv('PATH'));
        $this->setEnvironment('FAKE_SSH_SFTP_SERVER', $sftpServer);
        $this->setEnvironment('FAKE_SSH_LOG', $this->getSshLogPath());
    }

    protected function tearDown(): void
    {
        foreach ($this->originalEnvironment as $name => $value) {
            if ($value === false) {
                putenv($name);
                unset($_ENV[$name], $_SERVER[$name]);
                continue;
            }
            $this->setEnvironment($name, $value);
        }
        $this->originalEnvironment = [];
    }

    #[DataProvider('resticBinaryProvider')]
    public function testSftpRepositoryLifecycle(string $resticBinaryPath): void
    {
        $this->createClients($resticBinaryPath);

        $this->initRepository();
        $this->assertSshArguments();
        $this->createBackups();
        $this->checkRepository();
        $this->getSnapshots();
        $this->listSnapshotFiles();
        $this->findFiles();
        $this->getRepositoryStats();
        $this->repairRepository();
        $this->createRestore();
        $this->removeSnapshotById();
        $this->removeSnapshots();
    }

    public function testOverwriteIsRejected(): void
    {
        $this->createClients(TestData::RESTIC_TEST_PATH_0_20);

        $this->expectException(ActionException::class);
        $this->backupClient->createRepository(true, RepositoryLocationTypes::SFTP);
    }

    private function initRepository(): void
    {
        $result = $this->backupClient->createRepository(false, RepositoryLocationTypes::SFTP);

        $this->assertSame('initialized', $result->getResticResponse()->message_type);
        $this->assertSame($this->getExpectedRepository(), $result->getResticResponse()->repository);
        $this->assertFileExists($this->getRepositoryPath().'/config', 'Repository should be created on the server');
    }

    private function assertSshArguments(): void
    {
        $this->assertSame(
            [
                self::SFTP_HOST,
                '-p', (string) self::SFTP_PORT,
                '-l', self::SFTP_USER,
                '-i', self::SFTP_PRIVATE_KEY,
                '-o', 'BatchMode=yes',
                '-o', 'ConnectTimeout=30',
                '-o', 'ServerAliveInterval=60',
                '-o', 'ServerAliveCountMax=240',
                '-s', 'sftp',
            ],
            file($this->getSshLogPath(), FILE_IGNORE_NEW_LINES),
            'restic should call ssh with host, port, user, key, batch mode and keepalive'
        );
    }

    private function createBackups(): void
    {
        TestHelper::createTextFiles(TestData::BACKUP_TEST_PATH, TestData::BACKUP_TEST_FILES);
        $this->assertBackupSummary($this->backupClient->createBackup(RepositoryLocationTypes::SFTP)->getResticResponse());

        TestHelper::createTextFiles(TestData::BACKUP_TEST_PATH, TestData::NEXT_BACKUP_TEST_FILES);
        $this->assertBackupSummary($this->backupClient->createBackup(RepositoryLocationTypes::SFTP)->getResticResponse());
    }

    /**
     * @param array<object> $backupResponse
     */
    private function assertBackupSummary(array $backupResponse): void
    {
        $summaries = array_filter($backupResponse, static fn (object $line): bool => $line->message_type === 'summary');
        $this->assertCount(1, $summaries, 'Backup should report one summary');
        $this->assertIsString(reset($summaries)->snapshot_id);
    }

    private function checkRepository(): void
    {
        $processed = $this->backupClient->checkBackup(RepositoryLocationTypes::SFTP)->getProcessed();

        $this->assertSame('no errors were found', end($processed));
    }

    private function getSnapshots(): void
    {
        $snapshots = $this->manageClient->getSnapshots(RepositoryLocationTypes::SFTP)->getResticResponse();

        $this->assertInstanceOf(ArrayCollection::class, $snapshots);
        $this->assertCount(2, $snapshots);
        foreach ($snapshots as $snapshot) {
            $this->assertInstanceOf(Snapshot::class, $snapshot);
            $this->assertSame(TestData::BACKUP_TEST_HOSTNAME, $snapshot->getHostname());
        }
    }

    private function listSnapshotFiles(): void
    {
        $this->manageClient->setSnapshotId('latest');
        $snapshotFiles = $this->manageClient->listSnapshotFiles(RepositoryLocationTypes::SFTP)->getResticResponse();

        $this->assertInstanceOf(SnapshotFiles::class, $snapshotFiles);
        $this->assertCount(count(TestData::NEXT_BACKUP_TEST_FILES), $snapshotFiles->getFiles());
    }

    private function findFiles(): void
    {
        $this->manageClient->setFindPatterns(['file1.txt']);
        $foundFiles = $this->manageClient->findFiles(RepositoryLocationTypes::SFTP)->getResticResponse();

        $this->assertInstanceOf(FoundFiles::class, $foundFiles);
        $this->assertCount(2, $foundFiles->getSnapshots(), 'file1.txt is part of both snapshots');
    }

    private function getRepositoryStats(): void
    {
        $result = $this->manageClient->getRepositoryStats(RepositoryLocationTypes::SFTP);

        $this->assertStringContainsString('total_size', (string) $result->getOutput());
    }

    private function repairRepository(): void
    {
        $this->manageClient->setRepairType(RepairTypes::INDEX);
        $result = $this->manageClient->repairRepository(RepositoryLocationTypes::SFTP);

        $this->assertStringContainsString("'repair' 'index'", (string) $result->getCommandLine());
    }

    private function createRestore(): void
    {
        $this->restoreClient->createRestore(RepositoryLocationTypes::SFTP);

        $restoredBackupPath = TestData::RESTORE_TEST_PATH.str_replace('.', '', TestData::BACKUP_TEST_PATH);
        foreach (array_keys(TestData::NEXT_BACKUP_TEST_FILES) as $index) {
            $this->assertFileExists($restoredBackupPath.'/file'.($index + 1).'.txt');
        }
    }

    private function removeSnapshotById(): void
    {
        /** @var Snapshot $firstSnapshot */
        $firstSnapshot = $this->manageClient->getSnapshots(RepositoryLocationTypes::SFTP)->getResticResponse()->first();
        $this->manageClient->setSnapshotId($firstSnapshot->getId());
        $this->manageClient->removeSnapshotById(RepositoryLocationTypes::SFTP);

        $this->assertCount(1, $this->manageClient->getSnapshots(RepositoryLocationTypes::SFTP)->getResticResponse());
    }

    private function removeSnapshots(): void
    {
        $result = $this->manageClient->removeSnapshots(RepositoryLocationTypes::SFTP);

        $this->assertStringContainsString("'forget'", (string) $result->getCommandLine());
        $this->assertCount(1, $this->manageClient->getSnapshots(RepositoryLocationTypes::SFTP)->getResticResponse());
    }

    private function createClients(string $resticBinaryPath): void
    {
        $this->backupClient = Backup::create();
        $this->configureSftp($this->backupClient, $resticBinaryPath);
        $this->backupClient->setBackupPath(TestData::BACKUP_TEST_PATH);
        $this->backupClient->setTag(TestData::BACKUP_TEST_TAG);
        $this->backupClient->setHostName(TestData::BACKUP_TEST_HOSTNAME);

        $this->manageClient = Manage::create();
        $this->configureSftp($this->manageClient, $resticBinaryPath);
        $this->manageClient->setKeepDaily(7);

        $this->restoreClient = Restore::create();
        $this->configureSftp($this->restoreClient, $resticBinaryPath);
        $this->restoreClient->setRestoreTarget(TestData::RESTORE_TEST_PATH);
    }

    private function configureSftp(Configuration $client, string $resticBinaryPath): void
    {
        $client->setBinaryPath($resticBinaryPath);
        $client->setRepositoryPassword(TestData::REPOSITORY_TEST_PASSWORD);
        $client->setSftpHost(self::SFTP_HOST);
        $client->setSftpPort(self::SFTP_PORT);
        $client->setSftpUsername(self::SFTP_USER);
        $client->setSftpRepositoryPath($this->getRepositoryPath());
        $client->setSftpPrivateKeyPath(self::SFTP_PRIVATE_KEY);
    }

    /**
     * sftp-server resolves paths on the local file system, so the "remote" repository is absolute.
     */
    private function getRepositoryPath(): string
    {
        return dirname(__DIR__, 2).'/var/testSftp/repository';
    }

    private function getExpectedRepository(): string
    {
        return 'sftp://'.self::SFTP_USER.'@'.self::SFTP_HOST.':'.self::SFTP_PORT.'/'.$this->getRepositoryPath();
    }

    private function getSshLogPath(): string
    {
        return dirname(__DIR__, 2).'/var/testSftp/ssh-arguments.log';
    }

    private function findSftpServer(): ?string
    {
        foreach (self::SFTP_SERVER_CANDIDATES as $candidate) {
            if (is_file($candidate) && is_executable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Symfony Process prefers $_ENV/$_SERVER over getenv(), so all three are set.
     */
    private function setEnvironment(string $name, string $value): void
    {
        if (!array_key_exists($name, $this->originalEnvironment)) {
            $this->originalEnvironment[$name] = getenv($name);
        }
        putenv($name.'='.$value);
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}
