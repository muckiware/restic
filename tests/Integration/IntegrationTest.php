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
namespace MuckiRestic\Test\Integration;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\Depends;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Criteria;
use Doctrine\Common\Collections\Expr\Comparison;

use MuckiRestic\Test\TestData;
use MuckiRestic\Test\TestHelper;
use MuckiRestic\Library\Backup;
use MuckiRestic\Library\Manage;
use MuckiRestic\Library\Restore;
use MuckiRestic\Entity\Result\ResultEntity;
use MuckiRestic\Service\Helper;
use MuckiRestic\Core\RepairTypes;
use MuckiRestic\Entity\Result\ResticResponse\Snapshot;
use MuckiRestic\Entity\Result\ResticResponse\SnapshotFiles;
use MuckiRestic\Entity\Result\ResticResponse\FoundFiles;

class IntegrationTest extends TestCase
{
    protected Backup $backupClient;
    protected Manage $manageClient;
    protected Restore $restoreClient;

    public function createSetup($resticBinaryPath): void
    {
        Helper::deleteDirectory(TestData::REPOSITORY_TEST_PATH);
        Helper::deleteDirectory(TestData::BACKUP_TEST_PATH);
        Helper::deleteDirectory(TestData::RESTORE_TEST_PATH);

        $this->backupClient = Backup::create();
        $this->backupClient->setBinaryPath($resticBinaryPath);
        $this->backupClient->setRepositoryPassword(TestData::REPOSITORY_TEST_PASSWORD);
        $this->backupClient->setRepositoryPath(TestData::REPOSITORY_TEST_PATH);
        $this->backupClient->setBackupPath(TestData::BACKUP_TEST_PATH);
        $this->backupClient->setCompress(true);
        $this->backupClient->setSkipPrepareBackup(false);
        $this->backupClient->setTag(TestData::BACKUP_TEST_TAG);
        $this->backupClient->setHostName(TestData::BACKUP_TEST_HOSTNAME);


        $this->manageClient = Manage::create();
        $this->manageClient->setBinaryPath($resticBinaryPath);
        $this->manageClient->setRepositoryPassword(TestData::REPOSITORY_TEST_PASSWORD);
        $this->manageClient->setRepositoryPath(TestData::REPOSITORY_TEST_PATH);
        $this->manageClient->setBackupPath(TestData::BACKUP_TEST_PATH);
        $this->manageClient->setKeepDaily(7);
        $this->manageClient->setKeepWeekly(5);
        $this->manageClient->setKeepMonthly(12);
        $this->manageClient->setKeepYearly(75);

        $this->restoreClient = Restore::create();
        $this->restoreClient->setBinaryPath($resticBinaryPath);
        $this->restoreClient->setRepositoryPassword(TestData::REPOSITORY_TEST_PASSWORD);
        $this->restoreClient->setRepositoryPath(TestData::REPOSITORY_TEST_PATH);
        $this->restoreClient->setRestoreTarget(TestData::RESTORE_TEST_PATH);
//        $this->restoreClient->setRestoreItem();
    }

    public function testIntegration016(): void
    {
        $this->createSetup(TestData::RESTIC_TEST_PATH_0_16);

        $resultInit = $this->backupClient->createRepository(true);

        $this->assertInstanceOf(ResultEntity::class, $resultInit, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultInit->getCommandLine(), 'Command line should be a string');
        $this->assertIsFloat($resultInit->getDuration(), 'Duration should be a float');
        $this->assertSame('initialized', $resultInit->getResticResponse()->message_type, 'Repository should be initialized');
        $this->assertIsString($resultInit->getResticResponse()->id, 'Repository id should be a string');
        $this->assertSame(
            $resultInit->getResticResponse()->repository,
            TestData::REPOSITORY_TEST_PATH,
            'Repository path should be '.TestData::REPOSITORY_TEST_PATH
        );

        $this->backupRepository();
        $this->backupNextRepository();
        $this->checkRepository();
        $this->repairRepository();
        $this->getSnapshots();
        $this->listSnapshotFiles();
        $this->findFiles();
        $totalSizeFirstRun = $this->getRepositoryStats();
        $this->removeSnapshotById();
        $this->executePrune($totalSizeFirstRun);
        $this->removeSnapshots();
        $this->createRestore();
        $this->removeSnapshot();
    }

    public function testIntegration017(): void
    {
        $this->createSetup(TestData::RESTIC_TEST_PATH_0_17);

        $resultInit = $this->backupClient->createRepository(true);

        $this->assertInstanceOf(ResultEntity::class, $resultInit, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultInit->getCommandLine(), 'Command line should be a string');
        $this->assertIsFloat($resultInit->getDuration(), 'Duration should be a float');

        $this->backupRepository();
        $this->backupNextRepository();
        $this->checkRepository();
        $this->repairRepository();
        $this->getSnapshots();
        $this->listSnapshotFiles();
        $this->findFiles();
        $totalSizeFirstRun = $this->getRepositoryStats();
        $this->removeSnapshotById();
        $this->executePrune($totalSizeFirstRun);
        $this->removeSnapshots();
        $this->createRestore();
        $this->removeSnapshot();
    }

    public function testIntegration018(): void
    {
        $this->createSetup(TestData::RESTIC_TEST_PATH_0_18);

        $resultInit = $this->backupClient->createRepository(true);

        $this->assertInstanceOf(ResultEntity::class, $resultInit, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultInit->getCommandLine(), 'Command line should be a string');
        $this->assertIsFloat($resultInit->getDuration(), 'Duration should be a float');

        $this->backupRepository();
        $this->backupNextRepository();
        $this->checkRepository();
        $this->repairRepository();
        $this->getSnapshots();
        $this->listSnapshotFiles();
        $this->findFiles();
        $totalSizeFirstRun = $this->getRepositoryStats();
        $this->removeSnapshotById();
        $this->executePrune($totalSizeFirstRun);
        $this->removeSnapshots();
        $this->createRestore();
        $this->removeSnapshot();
    }

    public function testIntegration019(): void
    {
        $this->createSetup(TestData::RESTIC_TEST_PATH_0_19);

        $resultInit = $this->backupClient->createRepository(true);

        $this->assertInstanceOf(ResultEntity::class, $resultInit, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultInit->getCommandLine(), 'Command line should be a string');
        $this->assertIsFloat($resultInit->getDuration(), 'Duration should be a float');

        $this->backupRepository();
        $this->backupNextRepository();
        $this->checkRepository();
        $this->repairRepository();
        $this->getSnapshots();
        $this->listSnapshotFiles();
        $this->findFiles();
        $totalSizeFirstRun = $this->getRepositoryStats();
        $this->removeSnapshotById();
        $this->executePrune($totalSizeFirstRun);
        $this->removeSnapshots();
        $this->createRestore();
        $this->removeSnapshot();
    }

    public function testIntegration020(): void
    {
        $this->createSetup(TestData::RESTIC_TEST_PATH_0_20);

        $resultInit = $this->backupClient->createRepository(true);

        $this->assertInstanceOf(ResultEntity::class, $resultInit, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultInit->getCommandLine(), 'Command line should be a string');
        $this->assertIsFloat($resultInit->getDuration(), 'Duration should be a float');

        $this->backupRepository();
        $this->backupNextRepository();
        $this->checkRepository();
        $this->repairRepository();
        $this->getSnapshots();
        $this->listSnapshotFiles();
        $this->findFiles();
        $totalSizeFirstRun = $this->getRepositoryStats();
        $this->removeSnapshotById();
        $this->executePrune($totalSizeFirstRun);
        $this->removeSnapshots();
        $this->createRestore();
        $this->removeSnapshot();
    }
    public function repairRepository(): void
    {
        $this->manageClient->setRepairType(RepairTypes::INDEX);
        $resultIndex = $this->manageClient->repairRepository();

        $this->assertInstanceOf(ResultEntity::class, $resultIndex, 'Result should be an instance of ResultEntity');
        $this->assertStringContainsString('repair', $resultIndex->getCommandLine());
        $this->assertStringContainsString('index', $resultIndex->getCommandLine());
        $this->assertIsString($resultIndex->getResticResponse(), 'Repair output should be plain text');

        $this->manageClient->setRepairType(RepairTypes::SNAPSHOTS);
        $this->manageClient->setRepairDryRun(true);
        $resultSnapshots = $this->manageClient->repairRepository();
        $this->manageClient->setRepairDryRun(false);

        $this->assertInstanceOf(ResultEntity::class, $resultSnapshots, 'Result should be an instance of ResultEntity');
        $this->assertStringContainsString('--dry-run', $resultSnapshots->getCommandLine());
    }

    public function backupRepository(): void
    {
        TestHelper::createTextFiles(TestData::BACKUP_TEST_PATH, TestData::BACKUP_TEST_FILES);
        $resultBackup = $this->backupClient->createBackup();

        $this->assertInstanceOf(ResultEntity::class, $resultBackup, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultBackup->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultBackup->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultBackup->getDuration(), 'Duration should be a float');

        foreach ($resultBackup->getResticResponse() as $response) {

            if($response->message_type === 'summary') {
                $this->assertIsString($response->snapshot_id, 'Snapshot id should be a string');
            }
        }
    }

    public function backupNextRepository(): void
    {
        TestHelper::createTextFiles(TestData::BACKUP_TEST_PATH, TestData::NEXT_BACKUP_TEST_FILES);
        $resultBackup = $this->backupClient->createBackup();

        $this->assertInstanceOf(ResultEntity::class, $resultBackup, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultBackup->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultBackup->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultBackup->getDuration(), 'Duration should be a float');

        foreach ($resultBackup->getResticResponse() as $response) {

            if($response->message_type === 'summary') {
                $this->assertIsString($response->snapshot_id, 'Snapshot id should be a string');
            }
        }
    }

    #[Depends('testBackupRepository')]
    public function checkRepository(): void
    {
        $resultCheck = $this->backupClient->checkBackup();

        $this->assertInstanceOf(ResultEntity::class, $resultCheck, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultCheck->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultCheck->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultCheck->getDuration(), 'Duration should be a float');

        $processed = $resultCheck->getProcessed();
        $lastProcess = end($processed);
        $this->assertSame('no errors were found', $lastProcess, 'Message should be "no errors were found"');
    }

    #[Depends('testBackupRepository')]
    public function listSnapshotFiles(): void
    {
        $this->manageClient->setSnapshotId('latest');
        $result = $this->manageClient->listSnapshotFiles();

        /** @var SnapshotFiles $snapshotFiles */
        $snapshotFiles = $result->getResticResponse();

        $this->assertInstanceOf(ResultEntity::class, $result, 'Result should be an instance of ResultEntity');
        $this->assertInstanceOf(SnapshotFiles::class, $snapshotFiles, 'Restic response should be SnapshotFiles');
        $this->assertStringContainsString("'ls'", $result->getCommandLine());
        $this->assertIsString($snapshotFiles->getSnapshot()['id'], 'Snapshot id should be a string');
        $this->assertCount(count(TestData::NEXT_BACKUP_TEST_FILES), $snapshotFiles->getFiles(), 'Latest snapshot should contain all files of the second backup');
        $this->assertNotEmpty($snapshotFiles->getDirectories(), 'Snapshot should contain directories');

        $json = json_decode($snapshotFiles->toJson(), true);
        $this->assertIsArray($json, 'toJson() should return valid JSON');
        $this->assertSame($snapshotFiles->getSnapshot()['id'], $json['snapshot']['id']);
        $this->assertCount(count($snapshotFiles->getNodes()), $json['nodes']);
    }

    public function findFiles(): void
    {
        $this->manageClient->setFindPatterns(['file1.txt', 'FILE5.TXT']);
        $this->manageClient->setFindIgnoreCase(true);
        $result = $this->manageClient->findFiles();
        $this->manageClient->setFindIgnoreCase(false);

        /** @var FoundFiles $foundFiles */
        $foundFiles = $result->getResticResponse();

        $this->assertInstanceOf(ResultEntity::class, $result, 'Result should be an instance of ResultEntity');
        $this->assertInstanceOf(FoundFiles::class, $foundFiles, 'Restic response should be FoundFiles');
        $this->assertStringContainsString("'find'", $result->getCommandLine());
        $this->assertCount(2, $foundFiles->getSnapshots(), 'file1.txt is part of both snapshots');
        $this->assertSame(3, $foundFiles->getTotalHits(), 'file1.txt twice, file5.txt only in the second snapshot');
        $this->assertCount(2, $foundFiles->getPaths());

        $this->manageClient->setFindPatterns(['does-not-exist.txt']);
        $this->assertFalse($this->manageClient->findFiles()->getResticResponse()->hasMatches());

        $this->manageClient->setFindPatterns(['FILE5.TXT']);
        $this->assertFalse(
            $this->manageClient->findFiles()->getResticResponse()->hasMatches(),
            'Matching is case sensitive without setFindIgnoreCase()'
        );
    }

    public function getSnapshots(): void
    {
        $resultCheck = $this->manageClient->getSnapshots();

        $snapshotCollection = $resultCheck->getResticResponse();

        $this->assertInstanceOf(ResultEntity::class, $resultCheck, 'Result should be an instance of ResultEntity');
        $this->assertInstanceOf(ArrayCollection::class, $snapshotCollection, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultCheck->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultCheck->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultCheck->getDuration(), 'Duration should be a float');
        $this->assertCount(2, $snapshotCollection, 'Restic response should have 2 snapshots');

        /** @var Snapshot $snapshot */
        foreach ($snapshotCollection as $snapshot) {

            $hostname = $snapshot->getHostname();
            $this->assertIsString($hostname, 'Hostname should be a string');
            $this->assertSame(TestData::BACKUP_TEST_HOSTNAME, $hostname, 'Hostname should be '.TestData::BACKUP_TEST_HOSTNAME);
        }
    }

    public function removeSnapshotById(): void
    {
        $snapshotCollectionBefore = $this->manageClient->getSnapshots();
        $this->assertCount(2, $snapshotCollectionBefore->getResticResponse(), 'Restic response should have 2 snapshots before remove');

        /** @var Snapshot $firstSnapshot */
        $firstSnapshot = $snapshotCollectionBefore->getResticResponse()->first();

        $snapshotId = $firstSnapshot->getId();
        $this->manageClient->setSnapshotId($snapshotId);
        $resultCheck = $this->manageClient->removeSnapshotById();

        $this->assertInstanceOf(ResultEntity::class, $resultCheck, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultCheck->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultCheck->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultCheck->getDuration(), 'Duration should be a float');

        $snapshotCollectionAfter = $this->manageClient->getSnapshots();
        $this->assertCount(1, $snapshotCollectionAfter->getResticResponse(), 'Restic response should have 1 snapshots after remove');
    }

    public function removeSnapshots(): void
    {
        $snapshotCollectionBefore = $this->manageClient->getSnapshots();

        $resultCheck = $this->manageClient->removeSnapshots();

        $snapshotCollectionAfter = $this->manageClient->getSnapshots();

        $this->assertInstanceOf(ResultEntity::class, $resultCheck, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultCheck->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultCheck->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultCheck->getDuration(), 'Duration should be a float');
    }

    public function getRepositoryStats(): int
    {
        $resultStats = $this->manageClient->getRepositoryStats();

        $this->assertInstanceOf(ResultEntity::class, $resultStats, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultStats->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultStats->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultStats->getDuration(), 'Duration should be a float');
        $this->assertObjectHasProperty('total_size', $resultStats->getResticResponse(), 'Restic response should have total_size key');
        $this->assertObjectHasProperty('total_file_count', $resultStats->getResticResponse(), 'Restic response should have total_size key');
        $this->assertObjectHasProperty('snapshots_count', $resultStats->getResticResponse(), 'Restic response should have total_size key');

        $this->assertGreaterThan(0, $resultStats->getResticResponse()->total_size, 'Total size should be greater than 0');
        $this->assertGreaterThan(0, $resultStats->getResticResponse()->snapshots_count, 'Total size should be greater than 0');

        return $resultStats->getResticResponse()->total_size;
    }

    public function executePrune(int $totalSizeFirstRun): void
    {
        $executePruneResults = $this->manageClient->executePrune();
        $this->assertInstanceOf(ResultEntity::class, $executePruneResults, 'Result should be an instance of ResultEntity');
        $this->assertIsString($executePruneResults->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($executePruneResults->getOutput(), 'Output should be a string');
        $this->assertIsFloat($executePruneResults->getDuration(), 'Duration should be a float');

        $resultStats = $this->manageClient->getRepositoryStats();
        $this->assertLessThan($totalSizeFirstRun, $resultStats->getResticResponse()->total_size, 'Total size should be less than '.$totalSizeFirstRun.' after prune run');
    }

    public function createRestore(): void
    {
        $resultCheck = $this->restoreClient->createRestore();

        $this->assertInstanceOf(ResultEntity::class, $resultCheck, 'Result should be an instance of ResultEntity');
        $this->assertIsString($resultCheck->getCommandLine(), 'Command line should be a string');
        $this->assertIsString($resultCheck->getOutput(), 'Output should be a string');
        $this->assertIsFloat($resultCheck->getDuration(), 'Duration should be a float');
        $this->assertIsArray($resultCheck->getResticResponse(), 'Restic response should be an array');

        $fileCounter = 1;
        foreach (TestData::BACKUP_TEST_FILES as $file) {

            $filePath = TestData::RESTORE_TEST_PATH.str_replace('.','',TestData::BACKUP_TEST_PATH).DIRECTORY_SEPARATOR.'file'.$fileCounter.'.txt';
            $this->assertFileExists($filePath, 'File '.$filePath.'should exist');
        }

        foreach (TestData::NEXT_BACKUP_TEST_FILES as $file) {

            $filePath = TestData::RESTORE_TEST_PATH.str_replace('.','',TestData::BACKUP_TEST_PATH).DIRECTORY_SEPARATOR.'file'.$fileCounter.'.txt';
            $this->assertFileExists($filePath, 'File '.$filePath.'should exist');
        }
    }

    public function removeSnapshot(): void
    {
        $this->backupClient->createBackup();
        $snapshotCollection = $this->manageClient->getSnapshots()->getResticResponse();
        $this->assertCount(2, $snapshotCollection, 'Restic response should have 2 snapshots');

        /** @var Snapshot $lastSnapshot */
        $lastSnapshot = $this->manageClient->getSnapshots()->getResticResponse()->last();
        $firstSnapshot = $this->manageClient->getSnapshots()->getResticResponse()->first();
        $this->assertInstanceOf(Snapshot::class, $lastSnapshot, 'last item of snapshot collection should be an instance of Snapshot');

        $lastSnapshotShortId = $lastSnapshot->getShortId();
        $firstSnapshotShortId = $firstSnapshot->getShortId();
        $this->manageClient->setSnapshotId($lastSnapshotShortId);
        $this->manageClient->removeSnapshotById();

        $snapshotsAfterRemove = $this->manageClient->getSnapshots();

        /** @var ArrayCollection $snapshotCollectionAfterRemove */
        $snapshotCollectionAfterRemove = $snapshotsAfterRemove->getResticResponse();
        $this->assertCount(1, $snapshotCollectionAfterRemove, 'Restic response should have 1 snapshots after remove');

        $criteria = new Criteria();
        $criteria->where(new Comparison('short_id', '=', $firstSnapshotShortId));
        $criteria->orwhere(new Comparison('short_id', '=', $lastSnapshotShortId));
        $matchingCollection = $snapshotCollectionAfterRemove->matching($criteria);

        $this->assertCount(1, $matchingCollection, 'Restic response should have 1 snapshots after remove');
    }
}
