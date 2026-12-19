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
namespace MuckiRestic\Library;

use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

use MuckiRestic\Core\Commands;
use MuckiRestic\Entity\Result\ResultEntity;
use MuckiRestic\Exception\InvalidConfigurationException;

/**
 * validate → run → fail on error → wrap into a ResultEntity, shared by the location implementations.
 * Only for classes extending Configuration.
 */
trait ResticProcessTrait
{
    /**
     * @throws InvalidConfigurationException
     * @throws ProcessFailedException
     * @throws \Exception
     */
    private function runValidatedCommand(Commands $command): Process
    {
        if (!$this->checkInputParametersByCommand($command)) {
            throw new InvalidConfigurationException('Invalid configuration');
        }

        return $this->runCommand($command);
    }

    /**
     * @throws InvalidConfigurationException
     * @throws ProcessFailedException
     */
    private function runCommand(Commands $command): Process
    {
        $process = $this->createProcess($command);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return $process;
    }

    private function createResultEntity(Process $process, mixed $resticResponse): ResultEntity
    {
        $result = new ResultEntity();
        $result->setCommandLine($process->getCommandLine());
        $result->setStatus($process->getStatus());
        $result->setStartTime($process->getStartTime());
        $result->setEndTime($process->getLastOutputTime());
        $result->setDuration();
        $result->setOutput($process->getOutput());
        $result->setResticResponse($resticResponse);

        return $result;
    }
}
