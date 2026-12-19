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
namespace MuckiRestic\Library\Backup;

use MuckiRestic\Core\Commands;
use MuckiRestic\Entity\Result\ResultEntity;
use MuckiRestic\Exception\ActionException;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\BackupInterface;
use MuckiRestic\Library\Configuration;
use MuckiRestic\Library\ResticProcessTrait;
use MuckiRestic\ResultParser\BackupResultParser;
use MuckiRestic\ResultParser\CheckResultParser;
use MuckiRestic\Service\Json;

/**
 * Repository on an SFTP server: `restic -r sftp:user@host:/srv/restic-repo`.
 */
class Sftp extends Configuration implements BackupInterface
{
    use ResticProcessTrait;

    /**
     * @throws InvalidConfigurationException
     * @throws ActionException
     * @throws \Exception
     */
    public function createRepository(bool $overwrite=false): ResultEntity
    {
        if ($overwrite) {
            throw new ActionException(
                'Overwriting an existing repository is not supported for SFTP repositories, '
                .'remove the repository directory on the server first'
            );
        }

        $process = $this->runValidatedCommand(Commands::INIT_SFTP);

        return $this->createResultEntity($process, Json::decode($process->getOutput()));
    }

    /**
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function createBackup(): ResultEntity
    {
        if (!$this->checkInputParametersByCommand(Commands::BACKUP_SFTP)) {
            throw new InvalidConfigurationException('Invalid configuration');
        }

        if (!$this->skipPrepareBackup) {
            $this->prepareBackup();
        }
        $process = $this->runCommand(Commands::BACKUP_SFTP);

        $backupOutput = $process->getOutput();
        if ($this->isJsonOutput()) {
            $backupOutput = Json::decode(BackupResultParser::fixJsonOutput($backupOutput));
        }

        return $this->createResultEntity($process, $backupOutput);
    }

    /**
     * @throws InvalidConfigurationException
     */
    public function prepareBackup(): void
    {
        $this->runUnlockCommand();
        $this->runPruneCommand();
    }

    /**
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function checkBackup(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::CHECK_SFTP);

        $checkResult = CheckResultParser::textParserResult($process->getOutput());
        $checkResult->setCommandLine($process->getCommandLine());
        $checkResult->setStatus($process->getStatus());
        $checkResult->setStartTime($process->getStartTime());
        $checkResult->setEndTime($process->getLastOutputTime());
        $checkResult->setDuration();
        $checkResult->setOutput($process->getOutput());

        return $checkResult;
    }

    /**
     * @throws InvalidConfigurationException
     */
    public function runUnlockCommand(): void
    {
        $this->runCommand(Commands::UNLOCK_SFTP);
    }

    /**
     * @throws InvalidConfigurationException
     */
    public function runPruneCommand(): void
    {
        $this->runCommand(Commands::PRUNE_SFTP);
    }
}
