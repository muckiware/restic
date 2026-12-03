<?php declare(strict_types=1);
/**
 * MuckiRestic
 *
 * @category   Library
 * @package    MuckiRestic
 * @copyright  Copyright (c) 2024 by Muckiware
 * @license    MIT
 * @author     Muckiware
 *
 */
namespace MuckiRestic\Test\Library;

use PHPUnit\Framework\TestCase;

use MuckiRestic\Library\Configuration;
use MuckiRestic\Core\CommandParameterConfiguration;
use MuckiRestic\Test\TestData;
use MuckiRestic\Entity\CommandEntity;
use MuckiRestic\Entity\ParameterEntity;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Core\Commands;
use MuckiRestic\Core\RepairTypes;

class ConfigurationTest extends TestCase
{
    public function testCheckGetResticBinaryPath(): void
    {
        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setBinaryPath('/var/bin/restic');

        static::assertEquals('/var/bin/restic', $configuration->getBinaryPath(), 'Binary path should be /var/bin/restic');
    }

    public function testCheckGetResticBinaryPathWithoutSetting(): void
    {
        $configuration = $this->getMockForAbstractClass(Configuration::class);

        static::assertEquals('restic', $configuration->getBinaryPath(), 'Binary path should just be restic');
    }

    public function testCheckInputParametersByInvalidCommand(): void
    {
        $invalidCommand = 'TestCommand';
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage(
            'Invalid command '.Commands::TEST_COMMAND->value
        );
        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('password');
        $configuration->setRepositoryPath('/var/repository');
        $configuration->setBackupPath('/var/backup');

        $result = $configuration->checkInputParametersByCommand(Commands::TEST_COMMAND);
        $this->assertTrue($result, 'Check input parameters by command Backup should return true');
    }

    public function testExcludesAreEmptyByDefault(): void
    {
        $configuration = $this->getMockForAbstractClass(Configuration::class);

        static::assertSame([], $configuration->getExcludes());
    }

    public function testAddExcludeAppendsToTheList(): void
    {
        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setExcludes(['/host/var/cache']);
        $configuration->addExclude('/host/var/tmp');

        static::assertSame(['/host/var/cache', '/host/var/tmp'], $configuration->getExcludes());
    }

    public function testOptionLikeExcludeIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Parameter excludes must not start with a dash');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setExcludes(['/host/var/cache', '--delete']);
    }

    public function testEmptyExcludeIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Parameter excludes must not be empty');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->addExclude('  ');
    }

    public function testRepairPacksRequiresPackIds(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required parameter repairPackIds');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath('/srv/repo');
        $configuration->setRepairType(RepairTypes::PACKS);
        $configuration->checkInputParametersByCommand(Commands::REPAIR);
    }

    public function testRepairRequiresRepairType(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required parameter repairType');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath('/srv/repo');
        $configuration->checkInputParametersByCommand(Commands::REPAIR);
    }

    public function testRepairIndexPassesValidation(): void
    {
        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath('/srv/repo');
        $configuration->setRepairType(RepairTypes::INDEX);

        static::assertTrue($configuration->checkInputParametersByCommand(Commands::REPAIR));
    }

    public function testLsRequiresSnapshotId(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required parameter snapshotId');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath('/srv/repo');
        $configuration->checkInputParametersByCommand(Commands::LS);
    }

    public function testLsPassesValidation(): void
    {
        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath('/srv/repo');
        $configuration->setSnapshotId('latest');

        static::assertTrue($configuration->checkInputParametersByCommand(Commands::LS));
    }

    public function testFindRequiresPattern(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required parameter findPatterns');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath('/srv/repo');
        $configuration->checkInputParametersByCommand(Commands::FIND);
    }

    public function testFindPassesValidation(): void
    {
        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepositoryPassword('secret');
        $configuration->setRepositoryPath('/srv/repo');
        $configuration->setFindPatterns(['*.txt']);

        static::assertTrue($configuration->checkInputParametersByCommand(Commands::FIND));
    }

    public function testOptionLikeRepairPackIdIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Parameter repairPackIds must not start with a dash');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepairPackIds(['aaa111', '--read-all-packs']);
    }

    public function testEmptyRepairPackIdIsRejected(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Parameter repairPackIds must not be empty');

        $configuration = $this->getMockForAbstractClass(Configuration::class);
        $configuration->setRepairPackIds(['']);
    }

    protected function getCommandEntityParameters(): CommandEntity
    {
        $commandEntity = new CommandEntity();
        $parameterEntity = new ParameterEntity();
        $parameterEntity->setName('repositoryPath');
        $parameterEntity->setType('string');
        $parameterEntity->setRequired(true);
        $parameters[] = $parameterEntity;
        $commandEntity->setParameters($parameters);

        return $commandEntity;
    }
}