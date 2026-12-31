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
namespace MuckiRestic\Service;

use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

use MuckiRestic\Entity\Result\SshProbeResult;
use MuckiRestic\Exception\ActionException;
use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Library\Configuration;

/**
 * Helpers around the ssh client for SFTP repositories: read the host keys of a server so a user can
 * confirm their fingerprints, and test a connection against a pinned known_hosts file.
 * Processes run without a shell, never wait for input and are bound by the given timeout.
 */
class SshProbe
{
    /**
     * Reads the host keys offered by the server.
     *
     * @return list<string> known_hosts lines without comments
     * @throws InvalidConfigurationException
     * @throws ActionException when the server offers no key
     */
    public function scanHostKeys(string $host, ?int $port, float $timeout = 10.0): array
    {
        $this->assertHost($host);
        $this->assertPort($port);

        $command = ['ssh-keyscan', '-T', (string) $this->timeoutSeconds($timeout)];
        if ($port !== null) {
            $command[] = '-p';
            $command[] = (string) $port;
        }
        $command[] = '--';
        $command[] = $host;

        $process = $this->createProcess($command, $timeout + 2.0);
        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            throw new ActionException('Timeout while reading the SSH host keys');
        }

        $keys = $this->parseKeyscanOutput($process->getOutput());
        if ($keys === []) {
            throw new ActionException('The server did not return any SSH host key');
        }

        return $keys;
    }

    /**
     * @return list<string>
     */
    public function parseKeyscanOutput(string $output): array
    {
        $lines = [];
        foreach (preg_split('/\R/', $output) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @return string SHA256:<base64 without padding> of the key blob, like ssh-keygen -l
     * @throws ActionException
     */
    public function fingerprint(string $knownHostsLine): string
    {
        $fields = preg_split('/\s+/', trim($knownHostsLine)) ?: [];
        // "[@marker] hosts keytype base64key [comment]"
        if (isset($fields[0]) && str_starts_with($fields[0], '@')) {
            array_shift($fields);
        }
        $blob = isset($fields[2]) ? base64_decode($fields[2], true) : false;
        $knownType = isset($fields[1]) && preg_match('/^(ssh-|ecdsa-|sk-)/', $fields[1]) === 1;
        if (!$knownType || $blob === false || strlen($blob) < 8) {
            throw new ActionException('Invalid known_hosts line');
        }

        return 'SHA256:'.rtrim(base64_encode(hash('sha256', $blob, true)), '=');
    }

    /**
     * Opens the sftp subsystem with strict host key checking against $knownHostsPath and closes it again.
     *
     * @throws InvalidConfigurationException
     */
    public function testConnection(
        string $host,
        ?int $port,
        string $username,
        string $privateKeyPath,
        string $knownHostsPath,
        float $timeout = 15.0
    ): SshProbeResult {
        $this->assertHost($host);
        $this->assertPort($port);
        $this->assertUsername($username);
        $this->assertFilePath('privateKeyPath', $privateKeyPath);
        $this->assertFilePath('knownHostsPath', $knownHostsPath);

        $process = $this->createProcess(
            $this->buildConnectionCommand($host, $port, $username, $privateKeyPath, $knownHostsPath, $timeout),
            $timeout
        );
        $process->setInput('');
        try {
            $process->run();
        } catch (ProcessTimedOutException) {
            return new SshProbeResult(false, 'The SSH connection timed out');
        }

        return $this->evaluate($process);
    }

    /**
     * @return list<string>
     */
    public function buildConnectionCommand(
        string $host,
        ?int $port,
        string $username,
        string $privateKeyPath,
        string $knownHostsPath,
        float $timeout
    ): array {
        $command = [
            'ssh',
            '-o', 'BatchMode=yes',
            '-o', 'StrictHostKeyChecking=yes',
            '-o', 'UserKnownHostsFile="'.$knownHostsPath.'"',
            '-o', 'ConnectTimeout='.$this->timeoutSeconds($timeout),
            '-o', 'IdentitiesOnly=yes',
            '-i', $privateKeyPath,
        ];
        if ($port !== null) {
            $command[] = '-p';
            $command[] = (string) $port;
        }
        array_push($command, '-s', $username.'@'.$host, 'sftp');

        return $command;
    }

    private function evaluate(Process $process): SshProbeResult
    {
        if ($process->isSuccessful()) {
            return new SshProbeResult(true, 'The SSH connection was successful');
        }

        $error = $process->getErrorOutput();
        if (
            str_contains($error, 'REMOTE HOST IDENTIFICATION HAS CHANGED')
            || str_contains($error, 'Host key verification failed')
        ) {
            return new SshProbeResult(false, 'The SSH host key does not match the stored host key', true);
        }
        if (str_contains($error, 'Permission denied')) {
            return new SshProbeResult(false, 'The SSH server rejected the key or the user');
        }
        if (str_contains($error, 'timed out') || str_contains($error, 'Connection refused')) {
            return new SshProbeResult(false, 'The SSH server is not reachable');
        }

        return new SshProbeResult(false, sprintf('The SSH connection failed (exit code %d)', (int) $process->getExitCode()));
    }

    /**
     * @param list<string> $command
     */
    private function createProcess(array $command, float $timeout): Process
    {
        $process = new Process($command);
        $process->setTimeout($timeout);

        return $process;
    }

    private function timeoutSeconds(float $timeout): int
    {
        return max(1, (int) ceil($timeout));
    }

    /**
     * @throws InvalidConfigurationException
     */
    private function assertHost(string $host): void
    {
        if (preg_match(Configuration::SFTP_HOST_PATTERN, $host) !== 1) {
            throw InvalidConfigurationException::invalidValue('host', $host);
        }
    }

    /**
     * @throws InvalidConfigurationException
     */
    private function assertUsername(string $username): void
    {
        if (preg_match(Configuration::SFTP_USERNAME_PATTERN, $username) !== 1) {
            throw InvalidConfigurationException::invalidValue('username', $username);
        }
    }

    /**
     * Same check as setSftpPrivateKeyPath()/setSftpKnownHostsPath(), plus no `%`: ssh expands %-tokens in
     * UserKnownHostsFile and splits the value at spaces unless it is quoted.
     *
     * @throws InvalidConfigurationException
     */
    private function assertFilePath(string $parameter, string $path): void
    {
        Configuration::assertValidSshFilePath($parameter, $path);
        if (str_contains($path, '%')) {
            throw InvalidConfigurationException::invalidValue($parameter, $path);
        }
    }

    /**
     * @throws InvalidConfigurationException
     */
    private function assertPort(?int $port): void
    {
        if ($port !== null && ($port < 1 || $port > 65535)) {
            throw InvalidConfigurationException::invalidValue('port', (string) $port);
        }
    }
}
