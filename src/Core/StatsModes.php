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
namespace MuckiRestic\Core;

/**
 * Values of `restic stats --mode`.
 */
enum StatsModes: string
{
    /** Size of the restored files (restic default) */
    case RESTORE_SIZE = 'restore-size';
    /** Count of files by their content */
    case FILES_BY_CONTENTS = 'files-by-contents';
    /** Size of the repository data after deduplication and compression */
    case RAW_DATA = 'raw-data';
    /** Blobs per file */
    case BLOBS_PER_FILE = 'blobs-per-file';
}
