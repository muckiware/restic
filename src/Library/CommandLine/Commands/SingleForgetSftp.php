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
namespace MuckiRestic\Library\CommandLine\Commands;

use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\CommandLine\CommandLineInterface;
use MuckiRestic\Library\CommandLine\SftpRepository;
use MuckiRestic\Library\Configuration;

abstract class SingleForgetSftp implements CommandLineInterface
{
    /**
     * @return list<string>
     * @throws InvalidConfigurationException
     */
    public static function getCommandLine(Configuration $configuration): array
    {
        return SftpRepository::createCommandLine($configuration, SingleForget::getCommandLine(...));
    }

    /**
     * @param Configuration $configuration
     * @return array<string,string>
     * @throws InvalidConfigurationException
     */
    public static function getEnvParameters(Configuration $configuration): array
    {
        return SingleForget::getEnvParameters(SftpRepository::createConfiguration($configuration));
    }
}
