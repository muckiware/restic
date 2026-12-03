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
namespace MuckiRestic\ResultParser;

use MuckiRestic\Entity\Result\ResticResponse\FoundFiles;
use MuckiRestic\Service\Json;

/**
 * Parses the output of `restic find --json`. Unlike most restic commands this is a single JSON array
 * (`[{"matches":[...],"hits":1,"snapshot":"<id>"}, ...]`), identical for restic 0.16 up to 0.20.
 *
 * @phpstan-import-type FoundSnapshot from FoundFiles
 */
abstract class FindResultParser
{
    public static function parseJsonOutput(string $processOutput): FoundFiles
    {
        $processOutput = trim($processOutput);
        if ($processOutput === '') {
            return new FoundFiles();
        }

        $decoded = Json::decode($processOutput, true);
        if (!is_array($decoded)) {
            return new FoundFiles();
        }

        $snapshots = [];
        foreach ($decoded as $item) {
            if (is_array($item) && isset($item['snapshot']) && is_string($item['snapshot'])) {
                $snapshots[] = self::createSnapshot($item);
            }
        }

        return new FoundFiles($snapshots);
    }

    /**
     * @param array<mixed> $item
     * @return FoundSnapshot
     */
    private static function createSnapshot(array $item): array
    {
        $matches = [];
        foreach (is_array($item['matches'] ?? null) ? $item['matches'] : [] as $match) {
            if (is_array($match)) {
                /** @var array<string,mixed> $match */
                $matches[] = $match;
            }
        }

        return [
            'snapshot' => (string) $item['snapshot'],
            'hits' => is_int($item['hits'] ?? null) ? $item['hits'] : count($matches),
            'matches' => $matches,
        ];
    }
}
