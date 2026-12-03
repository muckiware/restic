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
namespace MuckiRestic\Library;

use MuckiRestic\Core\Defaults;
use Symfony\Component\Process\Process;

use MuckiRestic\Client;
use MuckiRestic\Core\CommandParameterConfiguration;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Core\Commands;
use MuckiRestic\Core\RepairTypes;
use MuckiRestic\Library\CommandLine\CommandLineFactory;

abstract class Configuration extends Client
{
    protected string $resticBinaryPath = 'restic';

    protected string $repositoryPath;
    protected string $repositoryPassword;

    protected ?string $backupPath = null;

    /**
     * forget command parameters
     * @var int
     */
    protected int $keepDaily=0;
    protected int $keepWeekly=0;
    protected int $keepMonthly=0;
    protected int $keepYearly=0;
    protected int $keepLast=0;

    protected ?string $tag = null;

    /**
     * @var array <string>
     */
    protected array $tags = [];

    /**
     * restic --exclude patterns of the backup command
     * @var list<string>
     */
    protected array $excludes = [];
    protected bool $skipPrepareBackup=false;
    protected bool $compress=true;
    protected string $restoreItem = 'latest';
    protected string $restoreTarget;

    protected bool $jsonOutput = true;
    protected bool $checkReadData = true;
    protected bool $noLock = false;

    /**
     * repair command parameters
     */
    protected ?RepairTypes $repairType = null;

    /**
     * pack ids for `restic repair packs`, at least one is required by restic
     * @var list<string>
     */
    protected array $repairPackIds = [];
    protected bool $repairReadAllPacks = false;
    protected bool $repairForget = false;
    protected bool $repairDryRun = false;

    /**
     * ls command parameters: paths inside the snapshot to limit the listing to
     * @var list<string>
     */
    protected array $lsPaths = [];
    protected bool $lsRecursive = false;
    protected ?string $snapshotId;

    /**
     * @var array <string>
     */
    protected array $snapshotIds = [];

    /**
     * Name for to create a snapshot by host name
     * @var string|null
     */
    protected ?string $hostName = null;

    /**
     * Name for to group hosts with forget command
     * @var string|null
     */
    protected ?string $groupBy = null;

    protected ?string $sftpUsername = null;
    protected ?string $sftpPassword = null;

    protected ?string $awsS3BucketName = null;
    protected ?string $awsS3Endpoint = null;
    protected ?string $awsS3Region = null;
    protected ?string $awsAccessKeyId = null;
    protected ?string $awsSecretAccessKey = null;

    public function setBinaryPath(string $path): void
    {
        $this->assertNotOptionLike('binaryPath', $path);
        $this->resticBinaryPath = $path;
    }

    public function getBinaryPath(): string
    {
        return $this->resticBinaryPath;
    }

    public function getProcessTimeout(): ?float
    {
        return $this->processTimeout;
    }

    /**
     * @param float|null $seconds Wall clock limit for a restic process. Null removes the limit.
     * @throws InvalidConfigurationException
     */
    public function setProcessTimeout(?float $seconds): void
    {
        $this->assertPositiveTimeout('processTimeout', $seconds);
        $this->processTimeout = $seconds;
    }

    public function getProcessIdleTimeout(): ?float
    {
        return $this->processIdleTimeout;
    }

    /**
     * @param float|null $seconds Abort after this long without output. Null disables it.
     * @throws InvalidConfigurationException
     */
    public function setProcessIdleTimeout(?float $seconds): void
    {
        $this->assertPositiveTimeout('processIdleTimeout', $seconds);
        $this->processIdleTimeout = $seconds;
    }

    /**
     * Symfony reads a timeout of 0 as "no limit". An unfilled integer field in a
     * consuming admin UI yields exactly 0, so accepting it would silently remove the
     * limit from a backup process. Null is the explicit way to ask for that.
     *
     * @throws InvalidConfigurationException
     */
    private function assertPositiveTimeout(string $parameter, ?float $seconds): void
    {
        if ($seconds !== null && $seconds <= 0) {
            throw InvalidConfigurationException::nonPositiveTimeout($parameter, $seconds);
        }
    }

    public function setRepositoryPath(string $path): void
    {
        $this->assertNotOptionLike('repositoryPath', $path);
        $this->repositoryPath = $path;
    }

    public function getRepositoryPath(): string
    {
        return $this->repositoryPath;
    }

    public function getRepositoryPassword(): string
    {
        return $this->repositoryPassword;
    }

    public function setRepositoryPassword(string $repositoryPassword): void
    {
        $this->repositoryPassword = $repositoryPassword;
    }

    public function getBackupPath(): ?string
    {
        return $this->backupPath;
    }

    public function setBackupPath(string $backupPath): void
    {
        $this->assertNotOptionLike('backupPath', $backupPath);
        $this->backupPath = $backupPath;
    }

    public function getKeepDaily(): int
    {
        return $this->keepDaily;
    }

    public function setKeepDaily(int $keepDaily): void
    {
        $this->keepDaily = $keepDaily;
    }

    public function getKeepWeekly(): int
    {
        return $this->keepWeekly;
    }

    public function setKeepWeekly(int $keepWeekly): void
    {
        $this->keepWeekly = $keepWeekly;
    }

    public function getKeepMonthly(): int
    {
        return $this->keepMonthly;
    }

    public function setKeepMonthly(int $keepMonthly): void
    {
        $this->keepMonthly = $keepMonthly;
    }

    public function getKeepYearly(): int
    {
        return $this->keepYearly;
    }

    public function setKeepYearly(int $keepYearly): void
    {
        $this->keepYearly = $keepYearly;
    }

    public function getKeepLast(): int
    {
        return $this->keepLast;
    }

    public function setKeepLast(int $keepLast): void
    {
        $this->keepLast = $keepLast;
    }

    public function isSkipPrepareBackup(): bool
    {
        return $this->skipPrepareBackup;
    }

    public function setSkipPrepareBackup(bool $skipPrepareBackup): void
    {
        $this->skipPrepareBackup = $skipPrepareBackup;
    }

    public function isCompress(): bool
    {
        return $this->compress;
    }

    public function setCompress(bool $compress): void
    {
        $this->compress = $compress;
    }

    public function getRestoreItem(): string
    {
        return $this->restoreItem;
    }

    public function setRestoreItem(string $restoreItem): void
    {
        $this->assertNotOptionLike('restoreItem', $restoreItem);
        $this->restoreItem = $restoreItem;
    }

    public function getRestoreTarget(): string
    {
        return $this->restoreTarget;
    }

    public function setRestoreTarget(string $restoreTarget): void
    {
        $this->assertNotOptionLike('restoreTarget', $restoreTarget);
        $this->restoreTarget = $restoreTarget;
    }

    public function isJsonOutput(): bool
    {
        return $this->jsonOutput;
    }

    public function setJsonOutput(bool $jsonOutput): void
    {
        $this->jsonOutput = $jsonOutput;
    }

    public function isCheckReadData(): bool
    {
        return $this->checkReadData;
    }

    public function setCheckReadData(bool $checkReadData): void
    {
        $this->checkReadData = $checkReadData;
    }

    public function isNoLock(): bool
    {
        return $this->noLock;
    }

    public function setNoLock(bool $noLock): void
    {
        $this->noLock = $noLock;
    }

    /**
     * @return list<string>
     */
    public function getLsPaths(): array
    {
        return $this->lsPaths;
    }

    /**
     * Paths inside the snapshot passed to `restic ls`. An empty list lists the whole snapshot.
     *
     * @param array<string> $lsPaths
     * @throws InvalidConfigurationException
     */
    public function setLsPaths(array $lsPaths): void
    {
        $this->lsPaths = [];
        foreach ($lsPaths as $lsPath) {
            $this->addLsPath($lsPath);
        }
    }

    /**
     * @throws InvalidConfigurationException
     */
    public function addLsPath(string $lsPath): void
    {
        if (trim($lsPath) === '') {
            throw InvalidConfigurationException::emptyValue('lsPaths');
        }
        $this->assertNotOptionLike('lsPaths', $lsPath);
        $this->lsPaths[] = $lsPath;
    }

    public function isLsRecursive(): bool
    {
        return $this->lsRecursive;
    }

    /**
     * Adds `--recursive` to `restic ls`, so directories given by setLsPaths() are listed with all subdirectories.
     */
    public function setLsRecursive(bool $lsRecursive): void
    {
        $this->lsRecursive = $lsRecursive;
    }

    public function getRepairType(): ?RepairTypes
    {
        return $this->repairType;
    }

    public function setRepairType(?RepairTypes $repairType): void
    {
        $this->repairType = $repairType;
    }

    /**
     * @return list<string>
     */
    public function getRepairPackIds(): array
    {
        return $this->repairPackIds;
    }

    /**
     * Pack ids passed to `restic repair packs`, as reported by `restic check`.
     *
     * @param array<string> $repairPackIds
     * @throws InvalidConfigurationException
     */
    public function setRepairPackIds(array $repairPackIds): void
    {
        foreach ($repairPackIds as $repairPackId) {
            if (trim($repairPackId) === '') {
                throw InvalidConfigurationException::emptyValue('repairPackIds');
            }
            $this->assertNotOptionLike('repairPackIds', $repairPackId);
        }
        $this->repairPackIds = array_values($repairPackIds);
    }

    /**
     * Only used by `restic repair index`: read all pack files to rebuild the index from scratch.
     */
    public function isRepairReadAllPacks(): bool
    {
        return $this->repairReadAllPacks;
    }

    public function setRepairReadAllPacks(bool $repairReadAllPacks): void
    {
        $this->repairReadAllPacks = $repairReadAllPacks;
    }

    /**
     * Only used by `restic repair snapshots`: remove the original snapshots after creating new ones.
     */
    public function isRepairForget(): bool
    {
        return $this->repairForget;
    }

    public function setRepairForget(bool $repairForget): void
    {
        $this->repairForget = $repairForget;
    }

    /**
     * Only used by `restic repair snapshots`: just print what would be done.
     */
    public function isRepairDryRun(): bool
    {
        return $this->repairDryRun;
    }

    public function setRepairDryRun(bool $repairDryRun): void
    {
        $this->repairDryRun = $repairDryRun;
    }

    public function getSnapshotId(): ?string
    {
        return $this->snapshotId;
    }

    public function setSnapshotId(?string $snapshotId): void
    {
        $this->assertNotOptionLike('snapshotId', $snapshotId);
        $this->snapshotId = $snapshotId;
    }

    /**
     * @return array<string>
     */
    public function getSnapshotIds(): array
    {
        return $this->snapshotIds;
    }

    /**
     * @param array<string> $snapshotIds
     * @return void
     */
    public function setSnapshotIds(array $snapshotIds): void
    {
        foreach ($snapshotIds as $snapshotId) {
            $this->assertNotOptionLike('snapshotIds', $snapshotId);
        }
        $this->snapshotIds = $snapshotIds;
    }

    /**
     * @param string $snapshotId
     * @return void
     */
    public function addSnapshotId(string $snapshotId): void
    {
        $this->assertNotOptionLike('snapshotIds', $snapshotId);
        $this->snapshotIds[] = $snapshotId;
    }
    public function getHostName(): ?string
    {
        return $this->hostName;
    }

    public function setHostName(string $hostName): void
    {
        $this->assertNotOptionLike('hostName', $hostName);
        $this->hostName = substr($hostName, 0, Defaults::MAXIMUM_RESTIC_PARAMETER_LENGTH);
    }

    public function getGroupBy(): ?string
    {
        return $this->groupBy;
    }

    public function setGroupBy(string $groupBy): void
    {
        $this->assertNotOptionLike('groupBy', $groupBy);
        $this->groupBy = substr($groupBy, 0, Defaults::MAXIMUM_RESTIC_PARAMETER_LENGTH);
    }

    public function getTag(): ?string
    {
        return $this->tag;
    }

    public function setTag(string $tag): void
    {
        $this->assertNotOptionLike('tags', $tag);
        $this->tags[] = $tag;
    }

    /**
     * @return array<string>
     */
    public function getTags(): array
    {
        return $this->tags;
    }

    /**
     * @param array<string> $tags
     */
    public function setTags(array $tags): void
    {
        foreach ($tags as $tag) {
            $this->assertNotOptionLike('tags', $tag);
        }
        $this->tags = $tags;
    }

    /**
     * @return list<string>
     */
    public function getExcludes(): array
    {
        return $this->excludes;
    }

    /**
     * Replaces all exclude patterns. Each one becomes a --exclude option of
     * the backup command, with restic's own pattern syntax.
     *
     * @param array<string> $excludes
     * @throws InvalidConfigurationException
     */
    public function setExcludes(array $excludes): void
    {
        foreach ($excludes as $exclude) {
            $this->assertValidExclude($exclude);
        }
        $this->excludes = array_values($excludes);
    }

    /**
     * @throws InvalidConfigurationException
     */
    public function addExclude(string $exclude): void
    {
        $this->assertValidExclude($exclude);
        $this->excludes[] = $exclude;
    }

    /**
     * @throws \Exception
     */
    public function checkInputParametersByCommand(Commands $commands): bool
    {
        $commandConfig = new CommandParameterConfiguration();
        $commandParameterConfiguration = $commandConfig->getCommandParameterConfigurationByCommand(
            $commands
        );

        if($commandParameterConfiguration === null) {
            throw new InvalidConfigurationException('Invalid command '.$commands->value);
        }

        foreach ($commandParameterConfiguration->getParameters() as $parameter) {

            if ($parameter->isRequired() && empty($this->{$parameter->getName()})) {
                throw new InvalidConfigurationException('Missing required parameter '.$parameter->getName());
            }
        }

        if($this->repositoryPath && $this->backupPath && $this->repositoryPath === $this->backupPath) {
            throw new InvalidConfigurationException('Repository path and backup path should not be the same');
        }

        $this->assertRepairPackIdsForPacksRepair($commands);

        return true;
    }

    /**
     * @return list<string>
     * @throws InvalidConfigurationException
     */
    public function getCommandArgumentsByCommand(Commands $command): array
    {
        $commandLineFactory = new CommandLineFactory();
        return $commandLineFactory->createCommandLine($this, $command);
    }

    /**
     * @throws InvalidConfigurationException
     * @return array<string,string>
     */
    public function getEnvParametersByCommand(Commands $command): array
    {
        $commandLineFactory = new CommandLineFactory();
        return $commandLineFactory->createEnvParameters($this, $command);
    }

    /**
     * @throws InvalidConfigurationException
     */
    public function createProcess(Commands $commands): Process
    {
        $this->assertBinaryIsExecutable();

        return $this->getProcess(
            $this->getCommandArgumentsByCommand($commands),
            $this->getEnvParametersByCommand($commands)
        );
    }

    public function getSftpUsername(): ?string
    {
        return $this->sftpUsername;
    }

    public function setSftpUsername(?string $sftpUsername): void
    {
        $this->sftpUsername = $sftpUsername;
    }

    public function getSftpPassword(): ?string
    {
        return $this->sftpPassword;
    }

    public function setSftpPassword(?string $sftpPassword): void
    {
        $this->sftpPassword = $sftpPassword;
    }

    public function getAwsAccessKeyId(): ?string
    {
        return $this->awsAccessKeyId;
    }

    public function setAwsAccessKeyId(?string $awsAccessKeyId): void
    {
        $this->awsAccessKeyId = $awsAccessKeyId;
    }

    public function getAwsS3Endpoint(): ?string
    {
        return $this->awsS3Endpoint;
    }

    public function setAwsS3Endpoint(?string $awsS3Endpoint): void
    {
        $this->assertNotOptionLike('awsS3Endpoint', $awsS3Endpoint);
        $this->awsS3Endpoint = $awsS3Endpoint;
    }

    public function getAwsS3Region(): ?string
    {
        return $this->awsS3Region;
    }

    public function setAwsS3Region(?string $awsS3Region): void
    {
        $this->awsS3Region = $awsS3Region;
    }

    public function getAwsSecretAccessKey(): ?string
    {
        return $this->awsSecretAccessKey;
    }

    public function setAwsSecretAccessKey(?string $awsSecretAccessKey): void
    {
        $this->awsSecretAccessKey = $awsSecretAccessKey;
    }

    public function getAwsS3BucketName(): ?string
    {
        return $this->awsS3BucketName;
    }

    public function setAwsS3BucketName(?string $awsS3BucketName): void
    {
        $this->awsS3BucketName = $awsS3BucketName;
    }

    /**
     * `restic repair packs` needs at least one pack id.
     *
     * @throws InvalidConfigurationException
     */
    private function assertRepairPackIdsForPacksRepair(Commands $commands): void
    {
        $isRepairCommand = $commands === Commands::REPAIR || $commands === Commands::REPAIR_AMAZON_S3;
        if ($isRepairCommand && $this->repairType === RepairTypes::PACKS && $this->repairPackIds === []) {
            throw new InvalidConfigurationException('Missing required parameter repairPackIds');
        }
    }

    /**
     * @throws InvalidConfigurationException
     */
    private function assertValidExclude(string $exclude): void
    {
        if (trim($exclude) === '') {
            throw InvalidConfigurationException::emptyValue('excludes');
        }
        $this->assertNotOptionLike('excludes', $exclude);
    }

    /**
     * Rejects values that restic would read as an option instead of a value.
     *
     * @throws InvalidConfigurationException
     */
    private function assertNotOptionLike(string $parameter, ?string $value): void
    {
        if ($value !== null && str_starts_with($value, '-')) {
            throw InvalidConfigurationException::optionLikeValue($parameter, $value);
        }
    }
}
