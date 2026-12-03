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

use MuckiRestic\Entity\Result\ResticResponse\SnapshotFiles;
use MuckiRestic\Service\Json;

/**
 * Parses the newline-delimited JSON of `restic ls --json`.
 * The line with struct_type "snapshot" describes the snapshot, every line with struct_type "node" is one entry.
 */
abstract class LsResultParser
{
    private const INTERNAL_KEYS = ['struct_type', 'message_type'];

    public static function parseJsonOutput(string $processOutput): SnapshotFiles
    {
        $snapshot = [];
        $nodes = [];

        foreach (preg_split('/\R/', $processOutput) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $item = Json::decode($line, true);
            if (!is_array($item)) {
                continue;
            }

            $structType = $item['struct_type'] ?? null;
            $item = array_diff_key($item, array_flip(self::INTERNAL_KEYS));

            if ($structType === 'snapshot') {
                $snapshot = $item;
            } elseif ($structType === 'node') {
                $nodes[] = $item;
            }
        }

        return new SnapshotFiles($snapshot, $nodes);
    }
}
