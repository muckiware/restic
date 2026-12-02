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

use MuckiRestic\Core\RepairTypes;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\CommandLine\CommandLineInterface;
use MuckiRestic\Library\Configuration;

abstract class Repair implements CommandLineInterface
{
    /**
     * @return list<string>
     * @throws InvalidConfigurationException
     */
    public static function getCommandLine(Configuration $configuration): array
    {
        return [
            $configuration->getBinaryPath(),
            ...self::getRepairArguments($configuration),
        ];
    }

    /**
     * Arguments from `repair` on, shared with RepairAmazonS3. Flags are only added
     * for the subcommand that knows them, restic rejects unknown flags.
     *
     * @return list<string>
     * @throws InvalidConfigurationException
     */
    public static function getRepairArguments(Configuration $configuration): array
    {
        $repairType = $configuration->getRepairType();
        if ($repairType === null) {
            throw new InvalidConfigurationException('Missing required parameter repairType');
        }

        return match ($repairType) {
            RepairTypes::INDEX => self::getIndexArguments($configuration),
            RepairTypes::PACKS => ['repair', 'packs', '--', ...$configuration->getRepairPackIds()],
            RepairTypes::SNAPSHOTS => self::getSnapshotsArguments($configuration),
        };
    }

    /**
     * @param Configuration $configuration
     * @return array<string,string>
     */
    public static function getEnvParameters(Configuration $configuration): array
    {
        return [
            'RESTIC_PASSWORD' => $configuration->getRepositoryPassword(),
            'RESTIC_REPOSITORY' => $configuration->getRepositoryPath(),
        ];
    }

    /**
     * @return list<string>
     */
    private static function getIndexArguments(Configuration $configuration): array
    {
        $arguments = ['repair', 'index'];
        if ($configuration->isRepairReadAllPacks()) {
            $arguments[] = '--read-all-packs';
        }

        return $arguments;
    }

    /**
     * @return list<string>
     */
    private static function getSnapshotsArguments(Configuration $configuration): array
    {
        $arguments = ['repair', 'snapshots'];
        if ($configuration->isRepairForget()) {
            $arguments[] = '--forget';
        }
        if ($configuration->isRepairDryRun()) {
            $arguments[] = '--dry-run';
        }
        $arguments[] = '--';

        return [...$arguments, ...array_values($configuration->getSnapshotIds())];
    }
}
