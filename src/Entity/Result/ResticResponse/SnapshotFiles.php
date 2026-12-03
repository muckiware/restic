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
namespace MuckiRestic\Entity\Result\ResticResponse;

use MuckiRestic\Service\Json;

/**
 * Result of `restic ls --json`: the listed snapshot and its nodes (files, directories, symlinks, ...).
 * The restic-internal markers `struct_type` and `message_type` are removed, all other fields are kept
 * as restic reports them, so the structure is the same for every supported restic version.
 */
class SnapshotFiles implements \JsonSerializable
{
    /**
     * @param array<string,mixed> $snapshot
     * @param list<array<string,mixed>> $nodes
     */
    public function __construct(
        protected array $snapshot = [],
        protected array $nodes = []
    ) {
    }

    /**
     * @return array<string,mixed>
     */
    public function getSnapshot(): array
    {
        return $this->snapshot;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function getNodes(): array
    {
        return $this->nodes;
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function getFiles(): array
    {
        return $this->getNodesByType('file');
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function getDirectories(): array
    {
        return $this->getNodesByType('dir');
    }

    /**
     * @return list<array<string,mixed>>
     */
    public function getNodesByType(string $type): array
    {
        return array_values(array_filter(
            $this->nodes,
            static fn (array $node): bool => ($node['type'] ?? null) === $type
        ));
    }

    /**
     * @return array{snapshot: array<string,mixed>, nodes: list<array<string,mixed>>}
     */
    public function toArray(): array
    {
        return [
            'snapshot' => $this->snapshot,
            'nodes' => $this->nodes,
        ];
    }

    /**
     * The snapshot is always encoded as JSON object, also when it is empty.
     *
     * @return array{snapshot: object, nodes: list<array<string,mixed>>}
     */
    public function jsonSerialize(): array
    {
        return [
            'snapshot' => (object) $this->snapshot,
            'nodes' => $this->nodes,
        ];
    }

    public function toJson(int $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE): string
    {
        return (string) Json::encode($this, $flags);
    }
}
