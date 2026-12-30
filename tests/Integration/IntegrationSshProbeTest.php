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
namespace MuckiRestic\Test\Integration;

use PHPUnit\Framework\TestCase;

use MuckiRestic\Exception\ActionException;
use MuckiRestic\Service\SshProbe;

/**
 * Runs SshProbe against the stand-ins in tests/Fixtures/sshprobe, which are put first in PATH. They
 * emulate the output and exit codes of OpenSSH's ssh and ssh-keyscan (host key check against the pinned
 * known_hosts file, "REMOTE HOST IDENTIFICATION HAS CHANGED", exit code 255). Skipped without /bin/sh.
 */
class IntegrationSshProbeTest extends TestCase
{
    private const FIXTURES = __DIR__.'/../Fixtures';
    private const MATCHING_KEY = self::FIXTURES.'/sftp/known_hosts_ed25519';
    private const OTHER_KEY = self::FIXTURES.'/sftp/known_hosts_other';

    /**
     * @var array<string,string|false>
     */
    private array $originalEnvironment = [];

    protected function setUp(): void
    {
        if (!is_executable('/bin/sh')) {
            $this->markTestSkipped('No /bin/sh available for the fake ssh scripts');
        }
        $this->setEnvironment('PATH', realpath(self::FIXTURES.'/sshprobe').PATH_SEPARATOR.getenv('PATH'));
        $this->setEnvironment('FAKE_SSH_SERVER_KEY_FILE', (string) realpath(self::MATCHING_KEY));
        $this->setEnvironment('FAKE_SSH_LOG', sys_get_temp_dir().'/muwa-sshprobe-'.getmypid().'.log');
    }

    protected function tearDown(): void
    {
        @unlink((string) getenv('FAKE_SSH_LOG'));
        foreach ($this->originalEnvironment as $name => $value) {
            $this->setEnvironment($name, $value);
        }
        $this->originalEnvironment = [];
    }

    public function testScanHostKeysReturnsKeyLinesAndPassesStrictArguments(): void
    {
        $probe = new SshProbe();

        $keys = $probe->scanHostKeys('backup.example.com', 2222, 5.0);

        $this->assertSame([trim((string) file_get_contents(self::MATCHING_KEY))], $keys);
        $this->assertSame(
            'SHA256:C/GulilLKMZB92cvKKVPobev3qbretfZQypcLH+8TnM',
            $probe->fingerprint($keys[0])
        );
        $this->assertSame(
            ['-T', '5', '-p', '2222', '--', 'backup.example.com'],
            file((string) getenv('FAKE_SSH_LOG'), FILE_IGNORE_NEW_LINES)
        );
    }

    public function testScanHostKeysFailsWithoutKeys(): void
    {
        $this->setEnvironment('FAKE_KEYSCAN_EMPTY', '1');

        $this->expectException(ActionException::class);
        (new SshProbe())->scanHostKeys('backup.example.com', null);
    }

    public function testConnectionSucceedsWithMatchingKnownHosts(): void
    {
        $result = (new SshProbe())->testConnection(
            'backup.example.com',
            2222,
            'restic-user',
            '/keys/id_ed25519',
            (string) realpath(self::MATCHING_KEY)
        );

        $this->assertTrue($result->isSuccess(), $result->getMessage());
        $this->assertFalse($result->isHostKeyMismatch());
        $this->assertContains('BatchMode=yes', file((string) getenv('FAKE_SSH_LOG'), FILE_IGNORE_NEW_LINES));
    }

    public function testConnectionReportsHostKeyMismatch(): void
    {
        $result = (new SshProbe())->testConnection(
            'backup.example.com',
            null,
            'restic-user',
            '/keys/id_ed25519',
            (string) realpath(self::OTHER_KEY)
        );

        $this->assertFalse($result->isSuccess());
        $this->assertTrue($result->isHostKeyMismatch());
        $this->assertStringNotContainsString('/keys/id_ed25519', $result->getMessage());
    }

    public function testConnectionReportsRejectedKeyWithoutMismatch(): void
    {
        $this->setEnvironment('FAKE_SSH_MODE', 'auth-fail');

        $result = (new SshProbe())->testConnection(
            'backup.example.com',
            null,
            'restic-user',
            '/keys/id_ed25519',
            (string) realpath(self::MATCHING_KEY)
        );

        $this->assertFalse($result->isSuccess());
        $this->assertFalse($result->isHostKeyMismatch());
    }

    private function setEnvironment(string $name, string|false $value): void
    {
        if (!array_key_exists($name, $this->originalEnvironment)) {
            $this->originalEnvironment[$name] = getenv($name);
        }
        if ($value === false) {
            putenv($name);
            unset($_ENV[$name], $_SERVER[$name]);
            return;
        }
        putenv($name.'='.$value);
        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}
