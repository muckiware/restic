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
 * `restic ls --json <snapshotId> [path...]`, always with JSON output.
 */
abstract class Ls implements CommandLineInterface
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
            'ls',
            '--repo='.$repository,
            '--json',
        ];

        if ($configuration->isLsRecursive()) {
            $command[] = '--recursive';
        }

        $command[] = '--';
        $command[] = (string) $configuration->getSnapshotId();

        foreach ($configuration->getLsPaths() as $lsPath) {
            $command[] = $lsPath;
        }

        return $command;
    }
}
