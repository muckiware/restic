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
namespace MuckiRestic\Library\Manage;

use Doctrine\Common\Collections\ArrayCollection;
use JsonMapper;
use Symfony\Component\Process\Process;

use MuckiRestic\Core\Commands;
use MuckiRestic\Core\Defaults;
use MuckiRestic\Entity\Result\ResticResponse\Snapshot;
use MuckiRestic\Entity\Result\ResultEntity;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\Configuration;
use MuckiRestic\Library\ManageInterface;
use MuckiRestic\Library\ResticProcessTrait;
use MuckiRestic\ResultParser\FindResultParser;
use MuckiRestic\ResultParser\LsResultParser;
use MuckiRestic\Service\Helper;
use MuckiRestic\Service\Json;

/**
 * Maintenance of a repository on an SFTP server: `restic -r sftp:user@host:/srv/restic-repo`.
 */
class Sftp extends Configuration implements ManageInterface
{
    use ResticProcessTrait;

    /**
     * @throws \JsonMapper_Exception
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function getSnapshots(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::SNAPSHOTS_SFTP);

        $snapshots = new ArrayCollection();
        if ($this->isJsonOutput()) {
            $mapper = new JsonMapper();
            foreach (json_decode($process->getOutput()) as $snapshot) {
                $snapshots->add($mapper->map($snapshot, new Snapshot()));
            }
        }

        return $this->createResultEntity($process, $snapshots);
    }

    /**
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function removeSnapshots(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::FORGET_SFTP);

        return $this->resultsExecution($process, $this->isJsonOutput());
    }

    /**
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function removeSnapshotById(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::SINGLE_FORGET_SFTP);

        return $this->resultsExecution($process, false, true);
    }

    public function resultsExecution(Process $process, bool $isJsonOutput, bool $skipVersionCheck=false): ResultEntity
    {
        $currentBinaryVersion = $this->getResticVersion()->getResticResponse()->getVersion();
        if ($isJsonOutput && Helper::checkBinaryVersion($currentBinaryVersion, $skipVersionCheck)) {
            return $this->createResultEntity($process, Json::decode($process->getOutput()));
        }

        return $this->createResultEntity($process, $process->getOutput());
    }

    /**
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function executePrune(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::PRUNE_SFTP);

        return $this->resultsExecution($process, false, true);
    }

    /**
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function getRepositoryStats(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::STATS_SFTP);

        return $this->resultsExecution($process, $this->isJsonOutput(), true);
    }

    /**
     * Runs `restic repair index|packs|snapshots`, selected by setRepairType().
     * Requires restic 0.16.0 or newer. The output is returned as plain text.
     *
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function repairRepository(): ResultEntity
    {
        if (!$this->checkInputParametersByCommand(Commands::REPAIR_SFTP)) {
            throw new InvalidConfigurationException('Invalid configuration');
        }

        $currentBinaryVersion = $this->getResticVersion()->getResticResponse()->getVersion();
        if (!Helper::checkBinaryVersion($currentBinaryVersion, false, Defaults::MIN_RESTIC_VERSION_REPAIR)) {
            throw InvalidConfigurationException::unsupportedResticVersion(
                'repair',
                Defaults::MIN_RESTIC_VERSION_REPAIR,
                $currentBinaryVersion
            );
        }

        return $this->resultsExecution($this->runCommand(Commands::REPAIR_SFTP), false, true);
    }

    /**
     * Runs `restic ls --json` for the snapshot set by setSnapshotId(), see Manage\Local::listSnapshotFiles().
     *
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function listSnapshotFiles(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::LS_SFTP);

        return $this->createResultEntity($process, LsResultParser::parseJsonOutput($process->getOutput()));
    }

    /**
     * Runs `restic find --json` for the patterns set by setFindPatterns(), see Manage\Local::findFiles().
     *
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function findFiles(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::FIND_SFTP);

        return $this->createResultEntity($process, FindResultParser::parseJsonOutput($process->getOutput()));
    }
}
