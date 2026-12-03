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
namespace MuckiRestic\Test\ResultParser;

use PHPUnit\Framework\TestCase;

use MuckiRestic\Entity\Result\ResticResponse\FoundFiles;
use MuckiRestic\Exception\JsonException;
use MuckiRestic\ResultParser\FindResultParser;
use MuckiRestic\Service\Json;

class FindResultParserTest extends TestCase
{
    /**
     * Output of `restic find --json '*.txt'`, identical for restic 0.16.5 to 0.20.0
     */
    private const OUTPUT = <<<'JSON'
[{"matches":[{"path":"/srv/data/a.txt","permissions":"-rw-r--r--","type":"file","mode":420,"mtime":"2026-12-03T10:25:26.79+01:00","uid":501,"gid":20,"size":2,"links":1},{"path":"/srv/data/sub/b.txt","permissions":"-rw-r--r--","type":"file","mode":420,"mtime":"2026-12-03T10:25:26.79+01:00","size":3,"links":1}],"hits":2,"snapshot":"9be1ad874e33c331781eff906c2d3e49b76e543a6a4182ff0bb664d6f1f779e4"},{"matches":[{"path":"/srv/data/a.txt","permissions":"-rw-r--r--","type":"file","mode":420,"mtime":"2026-12-03T10:25:26.79+01:00","size":2,"links":1}],"hits":1,"snapshot":"011782f870fbeabd9cf8724775382013feeacfe6814e79675b19bef00887326c"}]

JSON;

    public function testParsesSnapshotsAndMatches(): void
    {
        $result = FindResultParser::parseJsonOutput(self::OUTPUT);

        $this->assertInstanceOf(FoundFiles::class, $result);
        $this->assertCount(2, $result->getSnapshots());
        $this->assertSame(3, $result->getTotalHits());
        $this->assertTrue($result->hasMatches());
        $this->assertSame(
            [
                '9be1ad874e33c331781eff906c2d3e49b76e543a6a4182ff0bb664d6f1f779e4',
                '011782f870fbeabd9cf8724775382013feeacfe6814e79675b19bef00887326c'
            ],
            $result->getSnapshotIds()
        );
        $this->assertSame(['/srv/data/a.txt', '/srv/data/sub/b.txt'], $result->getPaths());
    }

    public function testMatchesCarryTheirSnapshotId(): void
    {
        $matches = FindResultParser::parseJsonOutput(self::OUTPUT)->getMatches();

        $this->assertCount(3, $matches);
        $this->assertSame('9be1ad874e33c331781eff906c2d3e49b76e543a6a4182ff0bb664d6f1f779e4', $matches[0]['snapshot']);
        $this->assertSame('/srv/data/sub/b.txt', $matches[1]['path']);
        $this->assertSame(3, $matches[1]['size']);
        $this->assertSame('011782f870fbeabd9cf8724775382013feeacfe6814e79675b19bef00887326c', $matches[2]['snapshot']);
    }

    public function testMatchesBySnapshotIdAcceptsShortId(): void
    {
        $result = FindResultParser::parseJsonOutput(self::OUTPUT);

        $this->assertCount(1, $result->getMatchesBySnapshotId('011782f8'));
        $this->assertCount(2, $result->getMatchesBySnapshotId('9be1ad874e33c331781eff906c2d3e49b76e543a6a4182ff0bb664d6f1f779e4'));
        $this->assertSame([], $result->getMatchesBySnapshotId('deadbeef'));
        $this->assertSame([], $result->getMatchesBySnapshotId(''));
    }

    public function testToJsonKeepsResticStructure(): void
    {
        $result = FindResultParser::parseJsonOutput(self::OUTPUT);

        $this->assertEquals(Json::decode(self::OUTPUT, true), Json::decode($result->toJson(), true));
        $this->assertStringContainsString('"/srv/data/a.txt"', $result->toJson(), 'Slashes should not be escaped');
        $this->assertSame($result->toJson(), json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function testNoMatchReturnsEmptyResult(): void
    {
        foreach (['[]', '', "\n"] as $output) {
            $result = FindResultParser::parseJsonOutput($output);

            $this->assertSame([], $result->getSnapshots());
            $this->assertSame(0, $result->getTotalHits());
            $this->assertFalse($result->hasMatches());
            $this->assertSame([], $result->getPaths());
            $this->assertSame('[]', $result->toJson());
        }
    }

    public function testInvalidJsonThrows(): void
    {
        $this->expectException(JsonException::class);
        FindResultParser::parseJsonOutput('[{"snapshot":"abc"');
    }
}
