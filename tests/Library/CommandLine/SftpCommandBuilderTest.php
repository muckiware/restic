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
namespace MuckiRestic\Test\Library\CommandLine;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use MuckiRestic\Core\Commands;
use MuckiRestic\Core\RepairTypes;
use MuckiRestic\Core\RepositoryLocationTypes;
use MuckiRestic\Exception\ActionException;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\Backup as BackupClient;
use MuckiRestic\Library\CommandLine\Commands\Backup;
use MuckiRestic\Library\CommandLine\Commands\BackupSftp;
use MuckiRestic\Library\CommandLine\Commands\Check;
use MuckiRestic\Library\CommandLine\Commands\CheckSftp;
use MuckiRestic\Library\CommandLine\Commands\Find;
use MuckiRestic\Library\CommandLine\Commands\FindSftp;
use MuckiRestic\Library\CommandLine\Commands\Forget;
use MuckiRestic\Library\CommandLine\Commands\ForgetSftp;
use MuckiRestic\Library\CommandLine\Commands\Init;
use MuckiRestic\Library\CommandLine\Commands\InitSftp;
use MuckiRestic\Library\CommandLine\Commands\Ls;
use MuckiRestic\Library\CommandLine\Commands\LsSftp;
use MuckiRestic\Library\CommandLine\Commands\Prune;
use MuckiRestic\Library\CommandLine\Commands\PruneSftp;
use MuckiRestic\Library\CommandLine\Commands\Repair;
use MuckiRestic\Library\CommandLine\Commands\RepairSftp;
use MuckiRestic\Library\CommandLine\Commands\Restore;
use MuckiRestic\Library\CommandLine\Commands\RestoreSftp;
use MuckiRestic\Library\CommandLine\Commands\SingleForget;
use MuckiRestic\Library\CommandLine\Commands\SingleForgetSftp;
use MuckiRestic\Library\CommandLine\Commands\Snapshots;
use MuckiRestic\Library\CommandLine\Commands\SnapshotsSftp;
use MuckiRestic\Library\CommandLine\Commands\Stats;
use MuckiRestic\Library\CommandLine\Commands\StatsSftp;
use MuckiRestic\Library\CommandLine\Commands\Unlock;
use MuckiRestic\Library\CommandLine\Commands\UnlockSftp;
use MuckiRestic\Library\CommandLine\SftpRepository;
use MuckiRestic\Library\Configuration;

class SftpCommandBuilderTest extends TestCase
{
    private const BINARY = '/usr/bin/restic';
    private const REPOSITORY = 'sftp:backup@storage.example.com:/srv/restic-repo';
    private const BATCH_MODE_OPTION =
        '--option="sftp.args=-o BatchMode=yes -o ServerAliveInterval=60 -o ServerAliveCountMax=240"';

    private function config(): Configuration
    {
        $configuration = BackupClient::create();
        $configuration->setBinaryPath(self::BINARY);
        $configuration->setRepositoryPassword('secret');
        $configuration->setBackupPath('/srv/data');
        $configuration->setRestoreTarget('/srv/restore');
        $configuration->setSnapshotId('abc12345');
        $configuration->setSnapshotIds(['abc12345']);
        $configuration->setHostName('shop01');
        $configuration->setTags(['nightly']);
        $configuration->setKeepDaily(7);
        $configuration->setRepairType(RepairTypes::INDEX);
        $configuration->setFindPatterns(['*.json']);
        $configuration->setSftpHost('storage.example.com');
        $configuration->setSftpUsername('backup');
        $configuration->setSftpRepositoryPath('/srv/restic-repo');

        return $configuration;
    }

    public function testRepositoryShortForm(): void
    {
        $this::assertSame(self::REPOSITORY, SftpRepository::createRepository($this->config()));
    }

    public function testRepositoryUrlFormWithPortKeepsAbsolutePath(): void
    {
        $configuration = $this->config();
        $configuration->setSftpPort(2222);

        $this::assertSame(
            'sftp://backup@storage.example.com:2222//srv/restic-repo',
            SftpRepository::createRepository($configuration)
        );
    }

    public function testRepositoryUrlFormWithPortKeepsRelativePath(): void
    {
        $configuration = $this->config();
        $configuration->setSftpPort(2222);
        $configuration->setSftpRepositoryPath('restic-repo');

        $this::assertSame(
            'sftp://backup@storage.example.com:2222/restic-repo',
            SftpRepository::createRepository($configuration)
        );
    }

    public function testRepositoryWithoutHostThrows(): void
    {
        $configuration = $this->config();
        $configuration->setSftpHost(null);

        $this->expectException(InvalidConfigurationException::class);
        SftpRepository::createRepository($configuration);
    }

    public function testInit(): void
    {
        $this::assertSame(
            [self::BINARY, self::BATCH_MODE_OPTION, 'init', '--repo='.self::REPOSITORY, '--json'],
            InitSftp::getCommandLine($this->config())
        );
    }

    public function testBackup(): void
    {
        $this::assertSame([
            self::BINARY,
            self::BATCH_MODE_OPTION,
            '--repo='.self::REPOSITORY,
            'backup',
            '--json',
            '--compression=auto',
            '--host=shop01',
            '--tag=nightly',
            '--',
            '/srv/data',
        ], BackupSftp::getCommandLine($this->config()));
    }

    public function testPrivateKeyIsQuotedForSshAndCsv(): void
    {
        $configuration = $this->config();
        $configuration->setSftpPrivateKeyPath('/home/backup user/.ssh/id_ed25519,old');

        $this::assertSame(
            '--option="sftp.args=-i ""/home/backup user/.ssh/id_ed25519,old""'
            .' -o BatchMode=yes -o ServerAliveInterval=60 -o ServerAliveCountMax=240"',
            InitSftp::getCommandLine($configuration)[1]
        );
    }

    public function testKnownHostsPathAddsStrictHostKeyChecking(): void
    {
        $configuration = $this->config();
        $configuration->setSftpKnownHostsPath('/tmp/muwa/kh');

        $this::assertSame('/tmp/muwa/kh', $configuration->getSftpKnownHostsPath());
        $this::assertSame(
            '--option="sftp.args=-o UserKnownHostsFile=""/tmp/muwa/kh"" -o StrictHostKeyChecking=yes'
            .' -o BatchMode=yes -o ServerAliveInterval=60 -o ServerAliveCountMax=240"',
            InitSftp::getCommandLine($configuration)[1]
        );
    }

    public function testKnownHostsWithPrivateKey(): void
    {
        $configuration = $this->config();
        $configuration->setSftpPrivateKeyPath('/tmp/muwa/key');
        $configuration->setSftpKnownHostsPath('/tmp/muwa/kh');

        $this::assertSame(
            '--option="sftp.args=-i ""/tmp/muwa/key"" -o UserKnownHostsFile=""/tmp/muwa/kh""'
            .' -o StrictHostKeyChecking=yes -o BatchMode=yes -o ServerAliveInterval=60'
            .' -o ServerAliveCountMax=240"',
            InitSftp::getCommandLine($configuration)[1]
        );
    }

    #[DataProvider('invalidKnownHostsPathProvider')]
    public function testKnownHostsPathRejectsQuoteAndControlChars(string $path): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->config()->setSftpKnownHostsPath($path);
    }

    /**
     * @return array<string,array{string}>
     */
    public static function invalidKnownHostsPathProvider(): array
    {
        return [
            'quote' => ['/tmp/a"b'],
            'newline' => ["/tmp/a\nb"],
            'option like' => ['-x'],
        ];
    }

    public function testWithoutKnownHostsUnchanged(): void
    {
        $configuration = $this->config();
        $configuration->setSftpKnownHostsPath('/tmp/muwa/kh');
        $configuration->setSftpKnownHostsPath(null);

        $this::assertNull($configuration->getSftpKnownHostsPath());
        $this::assertSame(self::BATCH_MODE_OPTION, InitSftp::getCommandLine($configuration)[1]);
    }

    /**
     * Every SFTP command is its local command with the sftp repository and the ssh option.
     *
     * @return array<string,array{callable(Configuration): list<string>, callable(Configuration): list<string>}>
     */
    public static function commandPairProvider(): array
    {
        return [
            'init' => [Init::getCommandLine(...), InitSftp::getCommandLine(...)],
            'backup' => [Backup::getCommandLine(...), BackupSftp::getCommandLine(...)],
            'check' => [Check::getCommandLine(...), CheckSftp::getCommandLine(...)],
            'snapshots' => [Snapshots::getCommandLine(...), SnapshotsSftp::getCommandLine(...)],
            'forget' => [Forget::getCommandLine(...), ForgetSftp::getCommandLine(...)],
            'singleForget' => [SingleForget::getCommandLine(...), SingleForgetSftp::getCommandLine(...)],
            'prune' => [Prune::getCommandLine(...), PruneSftp::getCommandLine(...)],
            'unlock' => [Unlock::getCommandLine(...), UnlockSftp::getCommandLine(...)],
            'stats' => [Stats::getCommandLine(...), StatsSftp::getCommandLine(...)],
            'repair' => [Repair::getCommandLine(...), RepairSftp::getCommandLine(...)],
            'restore' => [Restore::getCommandLine(...), RestoreSftp::getCommandLine(...)],
            'ls' => [Ls::getCommandLine(...), LsSftp::getCommandLine(...)],
            'find' => [Find::getCommandLine(...), FindSftp::getCommandLine(...)],
        ];
    }

    #[DataProvider('commandPairProvider')]
    public function testSftpCommandMatchesLocalCommand(callable $local, callable $sftp): void
    {
        $localConfiguration = $this->config();
        $localConfiguration->setRepositoryPath(self::REPOSITORY);
        $localCommand = $local($localConfiguration);

        $this::assertSame(
            [self::BINARY, self::BATCH_MODE_OPTION, ...array_slice($localCommand, 1)],
            $sftp($this->config())
        );
    }

    /**
     * @return array<string,array{callable(Configuration): array<string,string|null>}>
     */
    public static function repositoryFromEnvProvider(): array
    {
        return [
            'check' => [CheckSftp::getEnvParameters(...)],
            'prune' => [PruneSftp::getEnvParameters(...)],
            'unlock' => [UnlockSftp::getEnvParameters(...)],
            'stats' => [StatsSftp::getEnvParameters(...)],
            'repair' => [RepairSftp::getEnvParameters(...)],
        ];
    }

    #[DataProvider('repositoryFromEnvProvider')]
    public function testRepositoryFromEnvIsTheSftpRepository(callable $envParameters): void
    {
        $this::assertSame(
            ['RESTIC_PASSWORD' => 'secret', 'RESTIC_REPOSITORY' => self::REPOSITORY],
            $envParameters($this->config())
        );
    }

    public function testPasswordStaysOutOfTheCommandLine(): void
    {
        $commandLine = implode(' ', BackupSftp::getCommandLine($this->config()));

        $this::assertStringNotContainsString('secret', $commandLine);
        $this::assertSame(['RESTIC_PASSWORD' => 'secret'], BackupSftp::getEnvParameters($this->config()));
    }

    public function testCallerConfigurationIsNotChanged(): void
    {
        $configuration = $this->config();
        $configuration->setRepositoryPath('/srv/local-repo');

        UnlockSftp::getEnvParameters($configuration);
        BackupSftp::getCommandLine($configuration);

        $this::assertSame('/srv/local-repo', $configuration->getRepositoryPath());
    }

    /**
     * @return array<string,array{string, string|int}>
     */
    public static function invalidSftpValueProvider(): array
    {
        return [
            'host as ssh option' => ['setSftpHost', '-oProxyCommand=touch /tmp/pwned'],
            'host with whitespace' => ['setSftpHost', 'storage example.com'],
            'host with user' => ['setSftpHost', 'root@storage.example.com'],
            'host with port' => ['setSftpHost', 'storage.example.com:22'],
            'empty host' => ['setSftpHost', ''],
            'user with at' => ['setSftpUsername', 'backup@evil'],
            'user as option' => ['setSftpUsername', '-l'],
            'user with colon' => ['setSftpUsername', 'backup:x'],
            'port zero' => ['setSftpPort', 0],
            'port too high' => ['setSftpPort', 65536],
            'empty path' => ['setSftpRepositoryPath', ''],
            'path as option' => ['setSftpRepositoryPath', '-x'],
            'path with newline' => ['setSftpRepositoryPath', "/srv/repo\n-x"],
            'key with quote' => ['setSftpPrivateKeyPath', '/home/a"b/key'],
            'key as option' => ['setSftpPrivateKeyPath', '-oProxyCommand=x'],
        ];
    }

    #[DataProvider('invalidSftpValueProvider')]
    public function testInvalidSftpValuesAreRejected(string $setter, string|int $value): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->config()->$setter($value);
    }

    public function testSftpValuesCanBeReset(): void
    {
        $configuration = $this->config();
        $configuration->setSftpPort(2222);
        $configuration->setSftpPort(null);
        $configuration->setSftpPrivateKeyPath(null);

        $this::assertNull($configuration->getSftpPort());
        $this::assertNull($configuration->getSftpPrivateKeyPath());
    }

    /**
     * @return array<string,array{string}>
     */
    public static function requiredSftpParameterProvider(): array
    {
        return [
            'host' => ['sftpHost'],
            'username' => ['sftpUsername'],
            'repository path' => ['sftpRepositoryPath'],
        ];
    }

    #[DataProvider('requiredSftpParameterProvider')]
    public function testMissingSftpParameterFailsValidation(string $parameter): void
    {
        $configuration = $this->config();
        $configuration->{'set'.ucfirst($parameter)}(null);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required parameter '.$parameter);
        $configuration->checkInputParametersByCommand(Commands::BACKUP_SFTP);
    }

    public function testValidationWorksWithoutRepositoryPath(): void
    {
        $this::assertTrue($this->config()->checkInputParametersByCommand(Commands::BACKUP_SFTP));
    }

    public function testRepairPacksRequiresPackIds(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::PACKS);

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required parameter repairPackIds');
        $configuration->checkInputParametersByCommand(Commands::REPAIR_SFTP);
    }

    public function testSftpLocationDispatchesToSftpImplementation(): void
    {
        $this->expectException(ActionException::class);
        $this->expectExceptionMessage('not supported for SFTP repositories');

        /** @var BackupClient $client */
        $client = $this->config();
        $client->createRepository(true, RepositoryLocationTypes::SFTP);
    }
}
