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
 * Subcommands of `restic repair`, available since restic 0.16.0.
 */
enum RepairTypes: string
{
    /** Build a new index */
    case INDEX = 'index';
    /** Salvage damaged pack files */
    case PACKS = 'packs';
    /** Repair snapshots */
    case SNAPSHOTS = 'snapshots';
}
