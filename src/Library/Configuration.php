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
use MuckiRestic\Core\StatsModes;
use MuckiRestic\Library\CommandLine\CommandLineFactory;

abstract class Configuration extends Client
{
    public const SFTP_HOST_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9.-]*$/';
    public const SFTP_USERNAME_PATTERN = '/^[A-Za-z0-9_][A-Za-z0-9._-]*$/';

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
    protected ?StatsModes $statsMode = null;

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

    /**
     * find command parameters: patterns and snapshot filters
     * @var list<string>
     */
    protected array $findPatterns = [];
    protected bool $findIgnoreCase = false;
    protected ?string $findOldest = null;
    protected ?string $findNewest = null;

    /**
     * @var list<string>
     */
    protected array $findSnapshotIds = [];

    /**
     * @var list<string>
     */
    protected array $findHosts = [];

    /**
     * @var list<string>
     */
    protected array $findTags = [];

    /**
     * @var list<string>
     */
    protected array $findSnapshotPaths = [];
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

    /**
     * SFTP repository, `sftp:<sftpUsername>@<sftpHost>:<sftpRepositoryPath>`. Authentication runs through
     * ssh (key, ssh-agent or ~/.ssh/config), restic cannot pass a password to ssh.
     */
    protected ?string $sftpHost = null;
    protected ?int $sftpPort = null;
    protected ?string $sftpUsername = null;
    protected ?string $sftpRepositoryPath = null;
    protected ?string $sftpPrivateKeyPath = null;
    protected ?string $sftpKnownHostsPath = null;

    /**
     * Not used by restic: its sftp backend runs ssh non-interactively and cannot pass a password.
     */
    protected ?string $sftpPassword = null;

    protected ?string $awsS3BucketName = null;
    protected ?string $awsS3Endpoint = null;
    protected ?string $awsS3Region = null;
    protected ?string $awsAccessKeyId = null;
    protected ?string $awsSecretAccessKey = null;

    public function setBinaryPath(string $path): void
    {
        self::assertNotOptionLike('binaryPath', $path);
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
        self::assertNotOptionLike('repositoryPath', $path);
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
        self::assertNotOptionLike('backupPath', $backupPath);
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
        self::assertNotOptionLike('restoreItem', $restoreItem);
        $this->restoreItem = $restoreItem;
    }

    public function getRestoreTarget(): string
    {
        return $this->restoreTarget;
    }

    public function setRestoreTarget(string $restoreTarget): void
    {
        self::assertNotOptionLike('restoreTarget', $restoreTarget);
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
        self::assertNotOptionLike('lsPaths', $lsPath);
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

    /**
     * @return list<string>
     */
    public function getFindPatterns(): array
    {
        return $this->findPatterns;
    }

    /**
     * Patterns passed to `restic find`, e.g. `*.json` or `/var/www/html/config.php`. At least one is required.
     *
     * @param array<string> $findPatterns
     * @throws InvalidConfigurationException
     */
    public function setFindPatterns(array $findPatterns): void
    {
        $this->findPatterns = $this->createValueList('findPatterns', $findPatterns);
    }

    /**
     * @throws InvalidConfigurationException
     */
    public function addFindPattern(string $findPattern): void
    {
        self::assertNotEmptyOrOptionLike('findPatterns', $findPattern);
        $this->findPatterns[] = $findPattern;
    }

    public function isFindIgnoreCase(): bool
    {
        return $this->findIgnoreCase;
    }

    /**
     * Adds `--ignore-case` to `restic find`.
     */
    public function setFindIgnoreCase(bool $findIgnoreCase): void
    {
        $this->findIgnoreCase = $findIgnoreCase;
    }

    public function getFindOldest(): ?string
    {
        return $this->findOldest;
    }

    /**
     * Oldest modification date/time of the matches (`--oldest`), e.g. `2026-01-01` or `2026-01-01 08:00`.
     *
     * @throws InvalidConfigurationException
     */
    public function setFindOldest(?string $findOldest): void
    {
        if ($findOldest !== null) {
            self::assertNotEmptyOrOptionLike('findOldest', $findOldest);
        }
        $this->findOldest = $findOldest;
    }

    public function getFindNewest(): ?string
    {
        return $this->findNewest;
    }

    /**
     * Newest modification date/time of the matches (`--newest`), e.g. `2026-12-31` or `2026-12-31 18:00`.
     *
     * @throws InvalidConfigurationException
     */
    public function setFindNewest(?string $findNewest): void
    {
        if ($findNewest !== null) {
            self::assertNotEmptyOrOptionLike('findNewest', $findNewest);
        }
        $this->findNewest = $findNewest;
    }

    /**
     * @return list<string>
     */
    public function getFindSnapshotIds(): array
    {
        return $this->findSnapshotIds;
    }

    /**
     * Limits `restic find` to these snapshots (`--snapshot`). An empty list searches all snapshots.
     *
     * @param array<string> $findSnapshotIds
     * @throws InvalidConfigurationException
     */
    public function setFindSnapshotIds(array $findSnapshotIds): void
    {
        $this->findSnapshotIds = $this->createValueList('findSnapshotIds', $findSnapshotIds);
    }

    /**
     * @return list<string>
     */
    public function getFindHosts(): array
    {
        return $this->findHosts;
    }

    /**
     * Only considers snapshots of these hosts (`--host`).
     *
     * @param array<string> $findHosts
     * @throws InvalidConfigurationException
     */
    public function setFindHosts(array $findHosts): void
    {
        $this->findHosts = $this->createValueList('findHosts', $findHosts);
    }

    /**
     * @return list<string>
     */
    public function getFindTags(): array
    {
        return $this->findTags;
    }

    /**
     * Only considers snapshots with these tags (`--tag`). One entry may hold a comma separated list,
     * which restic reads as "all of these tags".
     *
     * @param array<string> $findTags
     * @throws InvalidConfigurationException
     */
    public function setFindTags(array $findTags): void
    {
        $this->findTags = $this->createValueList('findTags', $findTags);
    }

    /**
     * @return list<string>
     */
    public function getFindSnapshotPaths(): array
    {
        return $this->findSnapshotPaths;
    }

    /**
     * Only considers snapshots that include all of these (absolute) backup paths (`--path`).
     *
     * @param array<string> $findSnapshotPaths
     * @throws InvalidConfigurationException
     */
    public function setFindSnapshotPaths(array $findSnapshotPaths): void
    {
        $this->findSnapshotPaths = $this->createValueList('findSnapshotPaths', $findSnapshotPaths);
    }

    public function getRepairType(): ?RepairTypes
    {
        return $this->repairType;
    }

    public function setRepairType(?RepairTypes $repairType): void
    {
        $this->repairType = $repairType;
    }

    public function getStatsMode(): ?StatsModes
    {
        return $this->statsMode;
    }

    /**
     * `restic stats --mode`. Null adds no option, restic then uses restore-size.
     */
    public function setStatsMode(?StatsModes $statsMode): void
    {
        $this->statsMode = $statsMode;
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
            self::assertNotOptionLike('repairPackIds', $repairPackId);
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
        self::assertNotOptionLike('snapshotId', $snapshotId);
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
            self::assertNotOptionLike('snapshotIds', $snapshotId);
        }
        $this->snapshotIds = $snapshotIds;
    }

    /**
     * @param string $snapshotId
     * @return void
     */
    public function addSnapshotId(string $snapshotId): void
    {
        self::assertNotOptionLike('snapshotIds', $snapshotId);
        $this->snapshotIds[] = $snapshotId;
    }
    public function getHostName(): ?string
    {
        return $this->hostName;
    }

    public function setHostName(string $hostName): void
    {
        self::assertNotOptionLike('hostName', $hostName);
        $this->hostName = substr($hostName, 0, Defaults::MAXIMUM_RESTIC_PARAMETER_LENGTH);
    }

    public function getGroupBy(): ?string
    {
        return $this->groupBy;
    }

    public function setGroupBy(string $groupBy): void
    {
        self::assertNotOptionLike('groupBy', $groupBy);
        $this->groupBy = substr($groupBy, 0, Defaults::MAXIMUM_RESTIC_PARAMETER_LENGTH);
    }

    public function getTag(): ?string
    {
        return $this->tag;
    }

    public function setTag(string $tag): void
    {
        self::assertNotOptionLike('tags', $tag);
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
            self::assertNotOptionLike('tags', $tag);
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

        if(!empty($this->repositoryPath) && $this->backupPath && $this->repositoryPath === $this->backupPath) {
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

    /**
     * @throws InvalidConfigurationException
     */
    public function setSftpUsername(?string $sftpUsername): void
    {
        $this->assertMatches('sftpUsername', $sftpUsername, self::SFTP_USERNAME_PATTERN);
        $this->sftpUsername = $sftpUsername;
    }

    public function getSftpHost(): ?string
    {
        return $this->sftpHost;
    }

    /**
     * Host name or IPv4 address of the SFTP server. restic hands it to ssh as first argument,
     * so anything beyond a plain host name is rejected.
     *
     * @throws InvalidConfigurationException
     */
    public function setSftpHost(?string $sftpHost): void
    {
        $this->assertMatches('sftpHost', $sftpHost, self::SFTP_HOST_PATTERN);
        $this->sftpHost = $sftpHost;
    }

    public function getSftpPort(): ?int
    {
        return $this->sftpPort;
    }

    /**
     * @param int|null $sftpPort Null uses the ssh default (22 or the port from ~/.ssh/config).
     * @throws InvalidConfigurationException
     */
    public function setSftpPort(?int $sftpPort): void
    {
        if ($sftpPort !== null && ($sftpPort < 1 || $sftpPort > 65535)) {
            throw InvalidConfigurationException::invalidValue('sftpPort', (string) $sftpPort);
        }
        $this->sftpPort = $sftpPort;
    }

    public function getSftpRepositoryPath(): ?string
    {
        return $this->sftpRepositoryPath;
    }

    /**
     * Repository path on the SFTP server. An absolute path like `/srv/restic-repo`, or a path relative
     * to the home directory of the SFTP user.
     *
     * @throws InvalidConfigurationException
     */
    public function setSftpRepositoryPath(?string $sftpRepositoryPath): void
    {
        self::assertValidSftpPath('sftpRepositoryPath', $sftpRepositoryPath);
        $this->sftpRepositoryPath = $sftpRepositoryPath;
    }

    public function getSftpPrivateKeyPath(): ?string
    {
        return $this->sftpPrivateKeyPath;
    }

    /**
     * Private key file for ssh (`ssh -i`). Null leaves the key selection to ssh (ssh-agent, ~/.ssh/config).
     *
     * @throws InvalidConfigurationException
     */
    public function setSftpPrivateKeyPath(?string $sftpPrivateKeyPath): void
    {
        if ($sftpPrivateKeyPath !== null) {
            self::assertValidSshFilePath('sftpPrivateKeyPath', $sftpPrivateKeyPath);
        }
        $this->sftpPrivateKeyPath = $sftpPrivateKeyPath;
    }

    public function getSftpKnownHostsPath(): ?string
    {
        return $this->sftpKnownHostsPath;
    }

    /**
     * known_hosts file for ssh (`-o UserKnownHostsFile`). When set, ssh also runs with
     * `StrictHostKeyChecking=yes`: an unknown or changed host key fails the connection.
     * Null leaves host key handling to ssh (~/.ssh/known_hosts).
     *
     * @throws InvalidConfigurationException
     */
    public function setSftpKnownHostsPath(?string $sftpKnownHostsPath): void
    {
        if ($sftpKnownHostsPath !== null) {
            self::assertValidSshFilePath('sftpKnownHostsPath', $sftpKnownHostsPath);
        }
        $this->sftpKnownHostsPath = $sftpKnownHostsPath;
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
        self::assertNotOptionLike('awsS3Endpoint', $awsS3Endpoint);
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
        $isRepairCommand = in_array(
            $commands,
            [Commands::REPAIR, Commands::REPAIR_AMAZON_S3, Commands::REPAIR_SFTP],
            true
        );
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
        self::assertNotOptionLike('excludes', $exclude);
    }

    /**
     * @param array<string> $values
     * @return list<string>
     * @throws InvalidConfigurationException
     */
    private function createValueList(string $parameter, array $values): array
    {
        $list = [];
        foreach ($values as $value) {
            self::assertNotEmptyOrOptionLike($parameter, $value);
            $list[] = $value;
        }

        return $list;
    }

    /**
     * @throws InvalidConfigurationException
     */
    private static function assertNotEmptyOrOptionLike(string $parameter, string $value): void
    {
        if (trim($value) === '') {
            throw InvalidConfigurationException::emptyValue($parameter);
        }
        self::assertNotOptionLike($parameter, $value);
    }

    /**
     * @throws InvalidConfigurationException
     */
    private function assertMatches(string $parameter, ?string $value, string $pattern): void
    {
        if ($value !== null && preg_match($pattern, $value) !== 1) {
            throw InvalidConfigurationException::invalidValue($parameter, $value);
        }
    }

    /**
     * @throws InvalidConfigurationException
     */
    public static function assertValidSshFilePath(string $parameter, string $value): void
    {
        self::assertValidSftpPath($parameter, $value);
        if (str_contains($value, '"') || str_contains($value, '\\')) {
            throw InvalidConfigurationException::invalidValue($parameter, $value);
        }
    }

    /**
     * @throws InvalidConfigurationException
     */
    private static function assertValidSftpPath(string $parameter, ?string $value): void
    {
        if ($value === null) {
            return;
        }
        self::assertNotEmptyOrOptionLike($parameter, $value);
        if (preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
            throw InvalidConfigurationException::invalidValue($parameter, $value);
        }
    }

    /**
     * Rejects values that restic would read as an option instead of a value.
     *
     * @throws InvalidConfigurationException
     */
    private static function assertNotOptionLike(string $parameter, ?string $value): void
    {
        if ($value !== null && str_starts_with($value, '-')) {
            throw InvalidConfigurationException::optionLikeValue($parameter, $value);
        }
    }
}
