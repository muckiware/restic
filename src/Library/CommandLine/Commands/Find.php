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
namespace MuckiRestic\Library\CommandLine\Commands;

use MuckiRestic\Library\CommandLine\CommandLineInterface;
use MuckiRestic\Library\Configuration;

/**
 * `restic find --json [filters] -- <pattern>...`, always with JSON output.
 */
abstract class Find implements CommandLineInterface
{
    /**
     * @return list<string>
     */
    public static function getCommandLine(Configuration $configuration): array
    {
        return self::buildCommandLine($configuration, $configuration->getRepositoryPath());
    }

    /**
     * @param Configuration $configuration
     * @return array<string,string>
     */
    public static function getEnvParameters(Configuration $configuration): array
    {
        return [
            'RESTIC_PASSWORD' => $configuration->getRepositoryPassword()
        ];
    }

    /**
     * @return list<string>
     */
    public static function buildCommandLine(Configuration $configuration, string $repository): array
    {
        $command = [
            $configuration->getBinaryPath(),
            'find',
            '--repo='.$repository,
            '--json',
        ];

        if ($configuration->isFindIgnoreCase()) {
            $command[] = '--ignore-case';
        }
        if ($configuration->getFindOldest() !== null) {
            $command[] = '--oldest='.$configuration->getFindOldest();
        }
        if ($configuration->getFindNewest() !== null) {
            $command[] = '--newest='.$configuration->getFindNewest();
        }

        $command = array_merge(
            $command,
            self::createOptions('--snapshot=', $configuration->getFindSnapshotIds()),
            self::createOptions('--host=', $configuration->getFindHosts()),
            self::createOptions('--tag=', $configuration->getFindTags()),
            self::createOptions('--path=', $configuration->getFindSnapshotPaths()),
            ['--'],
            $configuration->getFindPatterns()
        );

        return $command;
    }

    /**
     * @param list<string> $values
     * @return list<string>
     */
    private static function createOptions(string $option, array $values): array
    {
        return array_map(static fn (string $value): string => $option.$value, $values);
    }
}
