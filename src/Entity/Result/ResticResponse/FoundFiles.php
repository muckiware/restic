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
 * Result of `restic find --json`: one entry per snapshot that contains at least one match.
 * Snapshots without a match are not reported by restic. The match fields are kept as restic reports them.
 *
 * @phpstan-type FoundSnapshot array{snapshot: string, hits: int, matches: list<array<string,mixed>>}
 */
class FoundFiles implements \JsonSerializable
{
    /**
     * @param list<FoundSnapshot> $snapshots
     */
    public function __construct(
        protected array $snapshots = []
    ) {
    }

    /**
     * @return list<FoundSnapshot>
     */
    public function getSnapshots(): array
    {
        return $this->snapshots;
    }

    /**
     * @return list<string>
     */
    public function getSnapshotIds(): array
    {
        return array_column($this->snapshots, 'snapshot');
    }

    public function getTotalHits(): int
    {
        return array_sum(array_column($this->snapshots, 'hits'));
    }

    public function hasMatches(): bool
    {
        return $this->getTotalHits() > 0;
    }

    /**
     * All matches of all snapshots, each extended by the key `snapshot` (the full snapshot id).
     *
     * @return list<array<string,mixed>>
     */
    public function getMatches(): array
    {
        $matches = [];
        foreach ($this->snapshots as $snapshot) {
            foreach ($snapshot['matches'] as $match) {
                $matches[] = ['snapshot' => $snapshot['snapshot']] + $match;
            }
        }

        return $matches;
    }

    /**
     * Matches of one snapshot, the id may be the full id or a prefix (e.g. the short id).
     *
     * @return list<array<string,mixed>>
     */
    public function getMatchesBySnapshotId(string $snapshotId): array
    {
        if ($snapshotId === '') {
            return [];
        }
        foreach ($this->snapshots as $snapshot) {
            if (str_starts_with($snapshot['snapshot'], $snapshotId)) {
                return $snapshot['matches'];
            }
        }

        return [];
    }

    /**
     * Distinct paths of all matches over all snapshots, in the order restic reported them.
     *
     * @return list<string>
     */
    public function getPaths(): array
    {
        $paths = array_map(
            static fn (array $match): string => (string) ($match['path'] ?? ''),
            $this->getMatches()
        );

        return array_values(array_unique(array_filter($paths, static fn (string $path): bool => $path !== '')));
    }

    /**
     * @return list<FoundSnapshot>
     */
    public function toArray(): array
    {
        return $this->snapshots;
    }

    /**
     * @return list<FoundSnapshot>
     */
    public function jsonSerialize(): array
    {
        return $this->snapshots;
    }

    public function toJson(int $flags = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE): string
    {
        return (string) Json::encode($this, $flags);
    }
}
