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
namespace MuckiRestic\Entity\Result;

/**
 * Outcome of SshProbe::testConnection(). The message is a fixed text per outcome and never contains
 * raw ssh output, so it holds no key or known_hosts paths.
 */
final class SshProbeResult
{
    public function __construct(
        private readonly bool $success,
        private readonly string $message,
        private readonly bool $hostKeyMismatch = false
    ) {
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    /**
     * True when ssh refused the server's host key (unknown or different from the pinned known_hosts file).
     */
    public function isHostKeyMismatch(): bool
    {
        return $this->hostKeyMismatch;
    }
}
