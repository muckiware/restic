<?php declare(strict_types=1);
/**
 * MuckiRestic
 *
 * @category   Library
 * @package    MuckiRestic
 * @copyright  Copyright (c) 2024-2026 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace MuckiRestic\Core;

enum Commands: string
{
    case INIT = 'Init';
    case INIT_AMAZON_S3 = 'InitAmazonS3';
    case INIT_SFTP = 'InitSftp';
    case BACKUP = 'Backup';
    case BACKUP_AMAZON_S3 = 'BackupAmazonS3';
    case BACKUP_SFTP = 'BackupSftp';
    case RESTORE = 'Restore';
    case RESTORE_AMAZON_S3 = 'RestoreAmazonS3';
    case RESTORE_SFTP = 'RestoreSftp';
    case FORGET = 'Forget';
    case FORGET_AMAZON_S3 = 'ForgetAmazonS3';
    case FORGET_SFTP = 'ForgetSftp';
    case PRUNE = 'Prune';
    case PRUNE_AMAZON_S3 = 'PruneAmazonS3';
    case PRUNE_SFTP = 'PruneSftp';
    case LIST = 'List';
    case SNAPSHOTS = 'Snapshots';
    case SNAPSHOTS_AMAZON_S3 = 'SnapshotsAmazonS3';
    case SNAPSHOTS_SFTP = 'SnapshotsSftp';
    case CHECK = 'Check';
    case CHECK_AMAZON_S3 = 'CheckAmazonS3';
    case CHECK_SFTP = 'CheckSftp';
    case VERSION = 'Version';
    case HELP = 'Help';
    case TEST_COMMAND = 'TestCommand';
    case UNLOCK = 'Unlock';
    case UNLOCK_AMAZON_S3 = 'UnlockAmazonS3';
    case UNLOCK_SFTP = 'UnlockSftp';
    case SINGLE_FORGET = 'SingleForget';
    case SINGLE_FORGET_AMAZON_S3 = 'SingleForgetAmazonS3';
    case SINGLE_FORGET_SFTP = 'SingleForgetSftp';
    case STATS = 'Stats';
    case STATS_AMAZON_S3 = 'StatsAmazonS3';
    case STATS_SFTP = 'StatsSftp';
    case REPAIR = 'Repair';
    case REPAIR_AMAZON_S3 = 'RepairAmazonS3';
    case REPAIR_SFTP = 'RepairSftp';
    case LS = 'Ls';
    case LS_AMAZON_S3 = 'LsAmazonS3';
    case LS_SFTP = 'LsSftp';
    case FIND = 'Find';
    case FIND_AMAZON_S3 = 'FindAmazonS3';
    case FIND_SFTP = 'FindSftp';
}
