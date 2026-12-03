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

use MuckiRestic\Entity\Result\ResticResponse\SnapshotFiles;
use MuckiRestic\Exception\JsonException;
use MuckiRestic\ResultParser\LsResultParser;
use MuckiRestic\Service\Json;

class LsResultParserTest extends TestCase
{
    /**
     * Output of restic 0.16 (struct_type only)
     */
    private const OUTPUT_0_16 = <<<'NDJSON'
{"time":"2026-12-02T19:29:16.779346627+01:00","tree":"019ef344","paths":["/tmp/lssrc"],"hostname":"web","username":"dev","program_version":"restic 0.16.5","id":"d46feaf0d664ea51","short_id":"d46feaf0","struct_type":"snapshot"}
{"name":"lssrc","type":"dir","path":"/tmp/lssrc","uid":501,"gid":20,"mode":2147484141,"permissions":"drwxr-xr-x","mtime":"2026-12-02T19:29:13.833820001+01:00","struct_type":"node"}
{"name":"a.txt","type":"file","path":"/tmp/lssrc/a.txt","uid":501,"gid":20,"size":2,"mode":420,"permissions":"-rw-r--r--","mtime":"2026-12-02T19:29:13.835138459+01:00","struct_type":"node"}

NDJSON;

    /**
     * Output of restic 0.17+ (additional message_type)
     */
    private const OUTPUT_0_17 = <<<'NDJSON'
{"time":"2026-12-02T19:29:27.564912549+01:00","tree":"012ee2c7","paths":["/tmp/lssrc"],"hostname":"web","program_version":"restic 0.17.3","summary":{"files_new":2},"id":"63a29b49541f43c6","short_id":"63a29b49","message_type":"snapshot","struct_type":"snapshot"}
{"name":"lssrc","type":"dir","path":"/tmp/lssrc","message_type":"node","struct_type":"node"}
{"name":"a.txt","type":"file","path":"/tmp/lssrc/a.txt","size":2,"message_type":"node","struct_type":"node"}
{"name":"b.txt","type":"file","path":"/tmp/lssrc/b.txt","size":3,"message_type":"node","struct_type":"node"}
NDJSON;

    public function testParsesSnapshotAndNodes(): void
    {
        $result = LsResultParser::parseJsonOutput(self::OUTPUT_0_16);

        $this->assertInstanceOf(SnapshotFiles::class, $result);
        $this->assertSame('d46feaf0d664ea51', $result->getSnapshot()['id']);
        $this->assertSame(['/tmp/lssrc'], $result->getSnapshot()['paths']);
        $this->assertCount(2, $result->getNodes());
        $this->assertCount(1, $result->getFiles());
        $this->assertCount(1, $result->getDirectories());
        $this->assertSame('/tmp/lssrc/a.txt', $result->getFiles()[0]['path']);
        $this->assertSame(2, $result->getFiles()[0]['size']);
    }

    public function testRemovesResticInternalMarkersForAllVersions(): void
    {
        $result = LsResultParser::parseJsonOutput(self::OUTPUT_0_17);

        $this->assertArrayNotHasKey('struct_type', $result->getSnapshot());
        $this->assertArrayNotHasKey('message_type', $result->getSnapshot());
        foreach ($result->getNodes() as $node) {
            $this->assertArrayNotHasKey('struct_type', $node);
            $this->assertArrayNotHasKey('message_type', $node);
        }
        $this->assertCount(2, $result->getFiles());
        $this->assertSame(['files_new' => 2], $result->getSnapshot()['summary']);
    }

    public function testToJsonReturnsSnapshotAndNodes(): void
    {
        $result = LsResultParser::parseJsonOutput(self::OUTPUT_0_17);

        $decoded = Json::decode($result->toJson(), true);

        $this->assertIsArray($decoded);
        $this->assertSame(['snapshot', 'nodes'], array_keys($decoded));
        $this->assertSame('63a29b49541f43c6', $decoded['snapshot']['id']);
        $this->assertCount(3, $decoded['nodes']);
        $this->assertStringContainsString('"/tmp/lssrc/a.txt"', $result->toJson(), 'Slashes should not be escaped');
        $this->assertSame($result->toJson(), json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function testEmptyOutputReturnsEmptyResult(): void
    {
        $result = LsResultParser::parseJsonOutput('');

        $this->assertSame([], $result->getSnapshot());
        $this->assertSame([], $result->getNodes());
        $this->assertSame('{"snapshot":{},"nodes":[]}', $result->toJson());
    }

    public function testInvalidJsonThrows(): void
    {
        $this->expectException(JsonException::class);
        LsResultParser::parseJsonOutput("{\"struct_type\":\"snapshot\"}\nno json");
    }
}
