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

use MuckiRestic\Core\StatsModes;
use MuckiRestic\Library\CommandLine\Commands\Stats;
use MuckiRestic\Library\CommandLine\Commands\StatsAmazonS3;
use MuckiRestic\Library\CommandLine\Commands\StatsSftp;
use MuckiRestic\Library\Manage;
use MuckiRestic\Library\Configuration;

class StatsModeTest extends TestCase
{
    private const BINARY = '/usr/bin/restic';

    private function config(): Configuration
    {
        $configuration = Manage::create();
        $configuration->setBinaryPath(self::BINARY);
        $configuration->setRepositoryPassword('secret');
        $configuration->setAwsS3Endpoint('s3:https://s3.example.com/bucket');
        $configuration->setSftpHost('storage.example.com');
        $configuration->setSftpUsername('backup');
        $configuration->setSftpRepositoryPath('/srv/restic-repo');
        $configuration->setJsonOutput(true);

        return $configuration;
    }

    public function testStatsWithoutModeUnchanged(): void
    {
        $configuration = $this->config();

        $this::assertNull($configuration->getStatsMode());
        $this::assertSame([self::BINARY, 'stats', '--json'], Stats::getCommandLine($configuration));
    }

    public function testModeCanBeReset(): void
    {
        $configuration = $this->config();
        $configuration->setStatsMode(StatsModes::RAW_DATA);
        $configuration->setStatsMode(null);

        $this::assertSame([self::BINARY, 'stats', '--json'], Stats::getCommandLine($configuration));
    }

    /**
     * @param class-string $command
     */
    #[DataProvider('commandProvider')]
    public function testStatsRawData(string $command): void
    {
        $configuration = $this->config();
        $configuration->setStatsMode(StatsModes::RAW_DATA);

        $line = $command::getCommandLine($configuration);
        $index = array_search('stats', $line, true);

        $this::assertIsInt($index);
        $this::assertSame('--mode=raw-data', $line[$index + 1]);
        $this::assertContains('--json', $line);
    }

    /**
     * @return array<string,array{class-string}>
     */
    public static function commandProvider(): array
    {
        return [
            'local' => [Stats::class],
            'amazon s3' => [StatsAmazonS3::class],
            'sftp' => [StatsSftp::class],
        ];
    }

    public function testModeValues(): void
    {
        $this::assertSame('restore-size', StatsModes::RESTORE_SIZE->value);
        $this::assertSame('files-by-contents', StatsModes::FILES_BY_CONTENTS->value);
        $this::assertSame('raw-data', StatsModes::RAW_DATA->value);
        $this::assertSame('blobs-per-file', StatsModes::BLOBS_PER_FILE->value);
    }
}
