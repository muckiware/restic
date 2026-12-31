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
namespace MuckiRestic\Library\CommandLine;

use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\Configuration;

/**
 * Turns a local command line into its SFTP variant: the repository becomes
 * `sftp:user@host:/path` (or `sftp://user@host:port//path` with a port) and the
 * ssh arguments are passed with `--option=sftp.args=...`.
 *
 * The *Sftp command classes reuse the local builders on a clone of the configuration,
 * so commands that read the repository from RESTIC_REPOSITORY work the same way.
 */
final class SftpRepository
{
    /**
     * BatchMode: ssh must never wait for a password or host key confirmation, restic runs it without a terminal.
     * ConnectTimeout: a host that drops packets would otherwise block every call for the kernel TCP timeout (~2 min).
     * ServerAlive*: SFTP servers close idle connections, which happens while restic processes large amounts
     * of unchanged data. A keepalive every 60s, tolerating 240 missed answers (4 hours), keeps it open.
     * Command line options take precedence over ~/.ssh/config.
     */
    private const SSH_OPTIONS = '-o BatchMode=yes -o ConnectTimeout=30 -o ServerAliveInterval=60 -o ServerAliveCountMax=240';

    /**
     * @throws InvalidConfigurationException
     */
    public static function createRepository(Configuration $configuration): string
    {
        $host = $configuration->getSftpHost();
        $username = $configuration->getSftpUsername();
        $path = $configuration->getSftpRepositoryPath();

        if (empty($host) || empty($username) || empty($path)) {
            throw new InvalidConfigurationException(
                'Missing required parameter sftpHost, sftpUsername or sftpRepositoryPath'
            );
        }

        $port = $configuration->getSftpPort();
        if ($port === null) {
            return sprintf('sftp:%s@%s:%s', $username, $host, $path);
        }

        // URL form: the path follows the first slash, an absolute path therefore yields "//".
        return sprintf('sftp://%s@%s:%d/%s', $username, $host, $port, $path);
    }

    /**
     * @throws InvalidConfigurationException
     */
    public static function createConfiguration(Configuration $configuration): Configuration
    {
        $sftpConfiguration = clone $configuration;
        $sftpConfiguration->setRepositoryPath(self::createRepository($configuration));

        return $sftpConfiguration;
    }

    /**
     * @param callable(Configuration): list<string> $localCommandLine
     * @return list<string>
     * @throws InvalidConfigurationException
     */
    public static function createCommandLine(Configuration $configuration, callable $localCommandLine): array
    {
        $commandLine = $localCommandLine(self::createConfiguration($configuration));

        return [
            $configuration->getBinaryPath(),
            self::createSshArgsOption($configuration),
            ...array_slice($commandLine, 1),
        ];
    }

    /**
     * restic parses each --option value as CSV and sftp.args with shell quoting,
     * so each path is double quoted as part of one word (`-i "<key>"`, `-o "UserKnownHostsFile=<path>"`)
     * and the whole value is quoted for CSV. A quote inside a word would split it, hence the path validation.
     */
    public static function createSshArgsOption(Configuration $configuration): string
    {
        $sshArgs = self::SSH_OPTIONS;
        $knownHostsPath = $configuration->getSftpKnownHostsPath();
        if ($knownHostsPath !== null) {
            $sshArgs = '-o "UserKnownHostsFile='.$knownHostsPath.'" -o StrictHostKeyChecking=yes '.$sshArgs;
        }
        $privateKeyPath = $configuration->getSftpPrivateKeyPath();
        if ($privateKeyPath !== null) {
            $sshArgs = '-i "'.$privateKeyPath.'" '.$sshArgs;
        }

        return '--option='.self::quoteCsv('sftp.args='.$sshArgs);
    }

    private static function quoteCsv(string $value): string
    {
        return '"'.str_replace('"', '""', $value).'"';
    }
}
