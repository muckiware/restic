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
namespace MuckiRestic\Library\Restore;

use MuckiRestic\Core\Commands;
use MuckiRestic\Entity\Result\ResultEntity;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\Configuration;
use MuckiRestic\Library\ResticProcessTrait;
use MuckiRestic\Library\RestoreInterface;
use MuckiRestic\ResultParser\RestoreResultParser;
use MuckiRestic\Service\Json;

/**
 * Restore from a repository on an SFTP server: `restic -r sftp:user@host:/srv/restic-repo`.
 */
class Sftp extends Configuration implements RestoreInterface
{
    use ResticProcessTrait;

    /**
     * @throws InvalidConfigurationException
     * @throws \Exception
     */
    public function createRestore(): ResultEntity
    {
        $process = $this->runValidatedCommand(Commands::RESTORE_SFTP);

        $resticVersion = $this->getResticVersion()->getResticResponse()->getVersion();
        if ($this->isJsonOutput() && version_compare($resticVersion, '0.16.0', '>=')) {
            $resultOutput = Json::decode(RestoreResultParser::fixJsonOutput($process->getOutput()));
        } else {
            $resultOutput = [$process->getOutput()];
        }

        return $this->createResultEntity($process, $resultOutput);
    }
}
