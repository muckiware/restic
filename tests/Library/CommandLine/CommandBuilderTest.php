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

use MuckiRestic\Core\RepairTypes;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\Backup as BackupClient;
use MuckiRestic\Library\Configuration;
use MuckiRestic\Library\CommandLine\Commands\Backup;
use MuckiRestic\Library\CommandLine\Commands\BackupAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Check;
use MuckiRestic\Library\CommandLine\Commands\CheckAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Find;
use MuckiRestic\Library\CommandLine\Commands\FindAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Forget;
use MuckiRestic\Library\CommandLine\Commands\ForgetAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Init;
use MuckiRestic\Library\CommandLine\Commands\InitAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\ListObjects;
use MuckiRestic\Library\CommandLine\Commands\Ls;
use MuckiRestic\Library\CommandLine\Commands\LsAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Prune;
use MuckiRestic\Library\CommandLine\Commands\PruneAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Repair;
use MuckiRestic\Library\CommandLine\Commands\RepairAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Restore;
use MuckiRestic\Library\CommandLine\Commands\RestoreAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\SingleForget;
use MuckiRestic\Library\CommandLine\Commands\SingleForgetAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Snapshots;
use MuckiRestic\Library\CommandLine\Commands\SnapshotsAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Stats;
use MuckiRestic\Library\CommandLine\Commands\StatsAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\Unlock;
use MuckiRestic\Library\CommandLine\Commands\UnlockAmazonS3;

class CommandBuilderTest extends TestCase
{
    private const BINARY   = '/usr/bin/restic';
    private const REPO     = '/srv/repo';
    private const ENDPOINT = 's3:https://s3.example.com/bucket';

    private function config(): Configuration
    {
        $configuration = BackupClient::create();
        $configuration->setBinaryPath(self::BINARY);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath(self::REPO);
        $configuration->setBackupPath('/srv/data');
        $configuration->setRestoreTarget('/srv/restore');
        $configuration->setSnapshotId('abc12345');
        $configuration->setSnapshotIds(['abc12345', 'def67890']);
        $configuration->setHostName('shop01');
        $configuration->setGroupBy('host');
        $configuration->setTags(['nightly']);
        $configuration->setKeepDaily(7);
        $configuration->setKeepWeekly(5);
        $configuration->setKeepMonthly(12);
        $configuration->setKeepYearly(75);
        $configuration->setKeepLast(3);
        $configuration->setAwsS3Endpoint(self::ENDPOINT);

        return $configuration;
    }

    public function testInit(): void
    {
        $this::assertSame(
            [self::BINARY, 'init', '--repo='.self::REPO, '--json'],
            Init::getCommandLine($this->config())
        );
    }

    public function testInitAmazonS3(): void
    {
        $this::assertSame(
            [self::BINARY, 'init', '--repo='.self::ENDPOINT, '--json'],
            InitAmazonS3::getCommandLine($this->config())
        );
    }

    public function testBackup(): void
    {
        $this::assertSame([
            self::BINARY,
            '--repo='.self::REPO,
            'backup',
            '--json',
            '--compression=auto',
            '--host=shop01',
            '--tag=nightly',
            '--',
            '/srv/data',
        ], Backup::getCommandLine($this->config()));
    }

    public function testBackupAmazonS3(): void
    {
        $this::assertSame([
            self::BINARY,
            '--repo='.self::ENDPOINT,
            'backup',
            '--json',
            '--compression=auto',
            '--host=shop01',
            '--tag=nightly',
            '--',
            '/srv/data',
        ], BackupAmazonS3::getCommandLine($this->config()));
    }

    public function testBackupWithExcludes(): void
    {
        $configuration = $this->config();
        $configuration->setExcludes(['/host/var/lib/docker', '/host/var/cache']);

        $this::assertSame([
            self::BINARY,
            '--repo='.self::REPO,
            'backup',
            '--json',
            '--compression=auto',
            '--host=shop01',
            '--tag=nightly',
            '--exclude=/host/var/lib/docker',
            '--exclude=/host/var/cache',
            '--',
            '/srv/data',
        ], Backup::getCommandLine($configuration));
    }

    public function testBackupAmazonS3WithExcludes(): void
    {
        $configuration = $this->config();
        $configuration->setExcludes(['*.tmp']);

        $this::assertSame([
            self::BINARY,
            '--repo='.self::ENDPOINT,
            'backup',
            '--json',
            '--compression=auto',
            '--host=shop01',
            '--tag=nightly',
            '--exclude=*.tmp',
            '--',
            '/srv/data',
        ], BackupAmazonS3::getCommandLine($configuration));
    }

    public function testCheck(): void
    {
        $this::assertSame(
            [self::BINARY, 'check', '--read-data'],
            Check::getCommandLine($this->config())
        );
    }

    public function testCheckAmazonS3(): void
    {
        $this::assertSame(
            [self::BINARY, '--repo='.self::ENDPOINT, 'check', '--read-data'],
            CheckAmazonS3::getCommandLine($this->config())
        );
    }

    public function testCheckReadsDataByDefault(): void
    {
        $this::assertContains('--read-data', Check::getCommandLine($this->config()));
    }

    public function testCheckWithoutReadData(): void
    {
        $configuration = $this->config();
        $configuration->setCheckReadData(false);
        $this::assertNotContains('--read-data', Check::getCommandLine($configuration));
        $this::assertNotContains('--read-data', CheckAmazonS3::getCommandLine($configuration));
    }

    public function testSnapshotsWithoutLockIsOptIn(): void
    {
        $configuration = $this->config();
        $this::assertNotContains('--no-lock', Snapshots::getCommandLine($configuration));
        $configuration->setNoLock(true);
        $this::assertContains('--no-lock', Snapshots::getCommandLine($configuration));
        $this::assertContains('--no-lock', SnapshotsAmazonS3::getCommandLine($configuration));
    }

    public function testSnapshots(): void
    {
        $this::assertSame(
            [self::BINARY, '--repo='.self::REPO, 'snapshots', '--json', '--host=shop01'],
            Snapshots::getCommandLine($this->config())
        );
    }

    public function testSnapshotsAmazonS3(): void
    {
        $this::assertSame(
            [self::BINARY, '--repo='.self::ENDPOINT, 'snapshots', '--json', '--host=shop01'],
            SnapshotsAmazonS3::getCommandLine($this->config())
        );
    }

    public function testForget(): void
    {
        $this::assertSame([
            self::BINARY,
            'forget',
            '--repo='.self::REPO,
            '--prune',
            '--json',
            '--host=shop01',
            '--keep-daily=7',
            '--keep-weekly=5',
            '--keep-monthly=12',
            '--keep-yearly=75',
            '--keep-last=3',
            '--group-by=host',
            '--tag=nightly',
            '--',
            'abc12345',
            'def67890',
        ], Forget::getCommandLine($this->config()));
    }

    public function testForgetAmazonS3(): void
    {
        $this::assertSame([
            self::BINARY,
            'forget',
            '--repo='.self::ENDPOINT,
            '--prune',
            '--json',
            '--host=shop01',
            '--keep-daily=7',
            '--keep-weekly=5',
            '--keep-monthly=12',
            '--keep-yearly=75',
            '--keep-last=3',
            '--group-by=host',
            '--tag=nightly',
            '--',
            'abc12345',
            'def67890',
        ], ForgetAmazonS3::getCommandLine($this->config()));
    }

    public function testSingleForget(): void
    {
        $this::assertSame(
            [self::BINARY, 'forget', '--repo='.self::REPO, '--', 'abc12345'],
            SingleForget::getCommandLine($this->config())
        );
    }

    public function testSingleForgetAmazonS3(): void
    {
        $this::assertSame(
            [self::BINARY, 'forget', '--repo='.self::ENDPOINT, '--', 'abc12345'],
            SingleForgetAmazonS3::getCommandLine($this->config())
        );
    }

    public function testRestore(): void
    {
        $this::assertSame([
            self::BINARY,
            'restore',
            '--repo='.self::REPO,
            '--target=/srv/restore',
            '--json',
            '--',
            'latest',
        ], Restore::getCommandLine($this->config()));
    }

    public function testRestoreAmazonS3(): void
    {
        $this::assertSame([
            self::BINARY,
            'restore',
            '--repo='.self::ENDPOINT,
            '--target=/srv/restore',
            '--json',
            '--',
            'latest',
        ], RestoreAmazonS3::getCommandLine($this->config()));
    }

    public function testPrune(): void
    {
        $this::assertSame([self::BINARY, 'prune'], Prune::getCommandLine($this->config()));
    }

    public function testPruneAmazonS3(): void
    {
        $this::assertSame(
            [self::BINARY, 'prune', '--repo='.self::ENDPOINT],
            PruneAmazonS3::getCommandLine($this->config())
        );
    }

    public function testStats(): void
    {
        $this::assertSame(
            [self::BINARY, 'stats', '--json'],
            Stats::getCommandLine($this->config())
        );
    }

    /**
     * Also covers finding B-5: this class used getRepositoryPath() instead of
     * getAwsS3Endpoint(), unlike every other AmazonS3 command.
     */
    public function testStatsAmazonS3UsesTheEndpoint(): void
    {
        $this::assertSame(
            [self::BINARY, '--repo='.self::ENDPOINT, 'stats', '--json'],
            StatsAmazonS3::getCommandLine($this->config())
        );
    }

    public function testUnlock(): void
    {
        $this::assertSame([self::BINARY, 'unlock'], Unlock::getCommandLine($this->config()));
    }

    public function testUnlockAmazonS3(): void
    {
        $this::assertSame(
            [self::BINARY, 'unlock', '--repo='.self::ENDPOINT],
            UnlockAmazonS3::getCommandLine($this->config())
        );
    }

    public function testRepairIndex(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::INDEX);

        $this::assertSame([self::BINARY, 'repair', 'index'], Repair::getCommandLine($configuration));
    }

    public function testRepairIndexReadAllPacks(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::INDEX);
        $configuration->setRepairReadAllPacks(true);

        $this::assertSame(
            [self::BINARY, 'repair', 'index', '--read-all-packs'],
            Repair::getCommandLine($configuration)
        );
    }

    public function testRepairPacks(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::PACKS);
        $configuration->setRepairPackIds(['aaa111', 'bbb222']);

        $this::assertSame(
            [self::BINARY, 'repair', 'packs', '--', 'aaa111', 'bbb222'],
            Repair::getCommandLine($configuration)
        );
    }

    public function testRepairSnapshotsWithoutIdsRepairsAll(): void
    {
        $configuration = $this->config();
        $configuration->setSnapshotIds([]);
        $configuration->setRepairType(RepairTypes::SNAPSHOTS);

        $this::assertSame(
            [self::BINARY, 'repair', 'snapshots', '--'],
            Repair::getCommandLine($configuration)
        );
    }

    public function testRepairSnapshotsWithFlagsAndIds(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::SNAPSHOTS);
        $configuration->setRepairForget(true);
        $configuration->setRepairDryRun(true);

        $this::assertSame(
            [self::BINARY, 'repair', 'snapshots', '--forget', '--dry-run', '--', 'abc12345', 'def67890'],
            Repair::getCommandLine($configuration)
        );
    }

    public function testRepairFlagsOnlyApplyToTheirSubcommand(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::INDEX);
        $configuration->setRepairForget(true);
        $configuration->setRepairDryRun(true);

        $this::assertSame([self::BINARY, 'repair', 'index'], Repair::getCommandLine($configuration));
    }

    public function testRepairWithoutTypeThrows(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required parameter repairType');

        Repair::getCommandLine($this->config());
    }

    public function testRepairAmazonS3(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::PACKS);
        $configuration->setRepairPackIds(['aaa111']);

        $this::assertSame(
            [self::BINARY, '--repo='.self::ENDPOINT, 'repair', 'packs', '--', 'aaa111'],
            RepairAmazonS3::getCommandLine($configuration)
        );
    }

    public function testRepairKeepsSecretsInEnv(): void
    {
        $configuration = $this->config();
        $configuration->setRepairType(RepairTypes::INDEX);

        $this::assertNotContains('secret', Repair::getCommandLine($configuration));
        $this::assertSame('secret', Repair::getEnvParameters($configuration)['RESTIC_PASSWORD']);
    }

    public function testListObjects(): void
    {
        $this::assertSame(
            [self::BINARY, '--repo='.self::REPO, 'list'],
            ListObjects::getCommandLine($this->config())
        );
    }

    public function testLs(): void
    {
        $this::assertSame(
            [self::BINARY, 'ls', '--repo='.self::REPO, '--json', '--', 'abc12345'],
            Ls::getCommandLine($this->config())
        );
    }

    public function testLsWithPathsAndRecursive(): void
    {
        $configuration = $this->config();
        $configuration->setLsPaths(['/srv/data/media', '/srv/data/config']);
        $configuration->setLsRecursive(true);

        $this::assertSame(
            [
                self::BINARY, 'ls', '--repo='.self::REPO, '--json', '--recursive',
                '--', 'abc12345', '/srv/data/media', '/srv/data/config'
            ],
            Ls::getCommandLine($configuration)
        );
    }

    public function testLsAmazonS3(): void
    {
        $configuration = $this->config();
        $configuration->setSnapshotId('latest');

        $this::assertSame(
            [self::BINARY, 'ls', '--repo='.self::ENDPOINT, '--json', '--', 'latest'],
            LsAmazonS3::getCommandLine($configuration)
        );
    }

    public function testLsKeepsSecretsInEnv(): void
    {
        $configuration = $this->config();
        $configuration->setAwsAccessKeyId('key-id');
        $configuration->setAwsSecretAccessKey('key-secret');

        $arguments = LsAmazonS3::getCommandLine($configuration);
        $env = LsAmazonS3::getEnvParameters($configuration);

        $this::assertNotContains('secret', $arguments);
        $this::assertNotContains('key-secret', $arguments);
        $this::assertSame('secret', $env['RESTIC_PASSWORD']);
        $this::assertSame('key-secret', $env['AWS_SECRET_ACCESS_KEY']);
        $this::assertSame('secret', Ls::getEnvParameters($configuration)['RESTIC_PASSWORD']);
    }

    public function testLsRejectsOptionLikePath(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->config()->setLsPaths(['--password-command=evil']);
    }

    public function testLsRejectsEmptyPath(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->config()->addLsPath('  ');
    }

    public function testFind(): void
    {
        $configuration = $this->config();
        $configuration->setFindPatterns(['*.json']);

        $this::assertSame(
            [self::BINARY, 'find', '--repo='.self::REPO, '--json', '--', '*.json'],
            Find::getCommandLine($configuration)
        );
    }

    public function testFindWithAllFilters(): void
    {
        $configuration = $this->config();
        $configuration->setFindPatterns(['*.yml', 'config.php']);
        $configuration->setFindIgnoreCase(true);
        $configuration->setFindOldest('2026-01-01');
        $configuration->setFindNewest('2026-12-31 18:00');
        $configuration->setFindSnapshotIds(['abc12345', 'def67890']);
        $configuration->setFindHosts(['shop01']);
        $configuration->setFindTags(['daily,shop', 'weekly']);
        $configuration->setFindSnapshotPaths(['/srv/data']);

        $this::assertSame(
            [
                self::BINARY, 'find', '--repo='.self::REPO, '--json', '--ignore-case',
                '--oldest=2026-01-01', '--newest=2026-12-31 18:00',
                '--snapshot=abc12345', '--snapshot=def67890', '--host=shop01',
                '--tag=daily,shop', '--tag=weekly', '--path=/srv/data',
                '--', '*.yml', 'config.php'
            ],
            Find::getCommandLine($configuration)
        );
    }

    public function testFindAmazonS3(): void
    {
        $configuration = $this->config();
        $configuration->addFindPattern('*.txt');

        $this::assertSame(
            [self::BINARY, 'find', '--repo='.self::ENDPOINT, '--json', '--', '*.txt'],
            FindAmazonS3::getCommandLine($configuration)
        );
    }

    public function testFindKeepsSecretsInEnv(): void
    {
        $configuration = $this->config();
        $configuration->setFindPatterns(['*.txt']);
        $configuration->setAwsAccessKeyId('key-id');
        $configuration->setAwsSecretAccessKey('key-secret');

        $arguments = FindAmazonS3::getCommandLine($configuration);
        $env = FindAmazonS3::getEnvParameters($configuration);

        $this::assertNotContains('secret', $arguments);
        $this::assertNotContains('key-secret', $arguments);
        $this::assertSame('secret', $env['RESTIC_PASSWORD']);
        $this::assertSame('key-secret', $env['AWS_SECRET_ACCESS_KEY']);
        $this::assertSame('secret', Find::getEnvParameters($configuration)['RESTIC_PASSWORD']);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidFindValueProvider(): array
    {
        return [
            'option-like pattern' => ['setFindPatterns', '--password-command=evil'],
            'empty pattern' => ['setFindPatterns', '  '],
            'option-like snapshot' => ['setFindSnapshotIds', '-x'],
            'option-like host' => ['setFindHosts', '--repo=/tmp'],
            'empty tag' => ['setFindTags', ''],
            'option-like path' => ['setFindSnapshotPaths', '--no-lock'],
        ];
    }

    #[DataProvider('invalidFindValueProvider')]
    public function testFindRejectsInvalidListValues(string $setter, string $value): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->config()->$setter([$value]);
    }

    public function testFindRejectsOptionLikeDate(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->config()->setFindOldest('--no-lock');
    }

    public function testFindRejectsEmptyPattern(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->config()->addFindPattern('');
    }

    /**
     * Regression for F-01: shell metacharacters stay inside one argv element
     * and are never interpreted.
     */
    public function testShellMetacharactersStayInOneArgument(): void
    {
        $configuration = $this->config();
        $configuration->setBackupPath('/srv/data; touch /tmp/pwned');

        $arguments = Backup::getCommandLine($configuration);

        $this::assertSame('/srv/data; touch /tmp/pwned', $arguments[array_key_last($arguments)]);
        $this::assertContains('--', $arguments);
        foreach ($arguments as $argument) {
            $this::assertIsString($argument);
        }
    }
}
