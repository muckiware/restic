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
namespace MuckiRestic\Test\Service;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use MuckiRestic\Exception\InvalidConfigurationException;
use MuckiRestic\Service\SshProbe;

class SshProbeTest extends TestCase
{
    private const KNOWN_HOSTS_FIXTURE = __DIR__.'/../Fixtures/sftp/known_hosts_ed25519';
    // ssh-keygen -lf tests/Fixtures/sftp/known_hosts_ed25519
    private const KNOWN_HOSTS_FINGERPRINT = 'SHA256:C/GulilLKMZB92cvKKVPobev3qbretfZQypcLH+8TnM';

    public function testFingerprintOfKnownLine(): void
    {
        $line = trim((string) file_get_contents(self::KNOWN_HOSTS_FIXTURE));

        $this->assertSame(self::KNOWN_HOSTS_FINGERPRINT, (new SshProbe())->fingerprint($line));
    }

    public function testFingerprintRejectsGarbage(): void
    {
        $this->expectException(\MuckiRestic\Exception\ActionException::class);
        (new SshProbe())->fingerprint('not a key line');
    }

    /**
     * @return array<string,array{string}>
     */
    public static function invalidHostProvider(): array
    {
        return [
            'option' => ['-oProxyCommand=x'],
            'space' => ['a b'],
            'empty' => [''],
        ];
    }

    #[DataProvider('invalidHostProvider')]
    public function testScanRejectsInvalidHost(string $host): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new SshProbe())->scanHostKeys($host, null);
    }

    public function testTestConnectionRejectsInvalidHostAndUser(): void
    {
        $probe = new SshProbe();
        try {
            $probe->testConnection('-oProxyCommand=x', null, 'user', '/k', '/h');
            $this->fail('invalid host accepted');
        } catch (InvalidConfigurationException) {
            $this->addToAssertionCount(1);
        }
        $this->expectException(InvalidConfigurationException::class);
        $probe->testConnection('example.com', null, '-oBad', '/k', '/h');
    }

    public function testScanRejectsInvalidPort(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new SshProbe())->scanHostKeys('example.com', 70000);
    }

    public function testParseKeyscanOutputDropsComments(): void
    {
        $output = "# backup.example.com:22 SSH-2.0-OpenSSH_9.6\n"
            ."backup.example.com ssh-ed25519 AAAAC3Nza\r\n"
            ."\n"
            ."  # indented comment\n"
            ."backup.example.com ssh-rsa AAAAB3Nza\n";

        $this->assertSame(
            ['backup.example.com ssh-ed25519 AAAAC3Nza', 'backup.example.com ssh-rsa AAAAB3Nza'],
            (new SshProbe())->parseKeyscanOutput($output)
        );
    }

    public function testConnectionCommandIsStrict(): void
    {
        $command = (new SshProbe())->buildConnectionCommand(
            'backup.example.com',
            2222,
            'restic-user',
            '/keys/id key',
            '/keys/known hosts',
            15.0
        );

        $this->assertSame('ssh', $command[0]);
        $this->assertContains('BatchMode=yes', $command);
        $this->assertContains('StrictHostKeyChecking=yes', $command);
        $this->assertContains('UserKnownHostsFile="/keys/known hosts"', $command);
        $this->assertContains('ConnectTimeout=15', $command);
        $this->assertContains('IdentitiesOnly=yes', $command);
        $this->assertSame('/keys/id key', $command[array_search('-i', $command, true) + 1]);
        $this->assertSame('2222', $command[array_search('-p', $command, true) + 1]);
        $this->assertSame(['-s', 'restic-user@backup.example.com', 'sftp'], array_slice($command, -3));
    }

    /**
     * @return array<string,array{string}>
     */
    public static function invalidPathProvider(): array
    {
        return [
            'quote' => ['/keys/a"b'],
            'leading dash' => ['-oProxyCommand=x'],
            'control character' => ["/keys/a\nb"],
            'percent' => ['/keys/%d/known_hosts'],
            'empty' => [''],
        ];
    }

    #[DataProvider('invalidPathProvider')]
    public function testConnectionRejectsInvalidKnownHostsPath(string $path): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new SshProbe())->testConnection('example.com', null, 'user', '/keys/id', $path);
    }

    #[DataProvider('invalidPathProvider')]
    public function testConnectionRejectsInvalidPrivateKeyPath(string $path): void
    {
        $this->expectException(InvalidConfigurationException::class);
        (new SshProbe())->testConnection('example.com', null, 'user', $path, '/keys/known_hosts');
    }

    public function testConnectionCommandWithoutPortHasNoPortOption(): void
    {
        $command = (new SshProbe())->buildConnectionCommand('h', null, 'u', '/k', '/h', 15.0);

        $this->assertNotContains('-p', $command);
    }
}
