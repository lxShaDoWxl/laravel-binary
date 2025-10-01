<?php

namespace ShadowLib\LaravelBinary\Tests;

use PHPUnit\Framework\Attributes\Test;
use ShadowLib\LaravelBinary\Hex;
use ShadowLib\LaravelBinary\Tests\Fixtures\SimpleModel;

class HexSerializationTest extends TestCase
{
    #[Test]
    public function hex_object_serializes_to_json_as_string_value()
    {
        $hex = Hex::fromString('deadbeef', 4);

        $serialized = json_encode($hex);
        $this->assertSame('"deadbeef"', $serialized);

        // Test with padded value
        $hexPadded = Hex::fromString('FF', 4);
        $serializedPadded = json_encode($hexPadded);
        $this->assertSame('"ff000000"', $serializedPadded);
    }

    #[Test]
    public function model_with_hex_cast_serializes_to_json_properly()
    {
        $model = new SimpleModel;
        $model->payload = 'cafebabe';

        $json = $model->toJson();
        $data = json_decode($json, true);

        $this->assertArrayHasKey('payload', $data);
        // The payload should be serialized as the hex string value
        $expectedValue = str_pad('cafebabe', 255 * 2, '0');
        $this->assertSame($expectedValue, $data['payload']);
    }

    #[Test]
    public function model_collection_with_hex_fields_serializes_correctly()
    {
        $models = collect([
            tap(new SimpleModel, fn ($m) => $m->payload = 'dead'),
            tap(new SimpleModel, fn ($m) => $m->payload = 'beef'),
            tap(new SimpleModel, fn ($m) => $m->payload = null),
        ]);

        $json = $models->toJson();
        $data = json_decode($json, true);

        $this->assertCount(3, $data);
        $this->assertSame(str_pad('dead', 255 * 2, '0'), $data[0]['payload']);
        $this->assertSame(str_pad('beef', 255 * 2, '0'), $data[1]['payload']);
        $this->assertNull($data[2]['payload']);
    }

    #[Test]
    public function hex_object_can_be_reconstructed_from_json()
    {
        $original = Hex::fromString('0xcafebabe', 4);
        $json = json_encode($original);
        $hexValue = json_decode($json, true);

        // Reconstruct Hex from the serialized value
        $reconstructed = Hex::fromString($hexValue, 4);

        $this->assertSame($original->value(), $reconstructed->value());
        $this->assertSame($original->size(), $reconstructed->size());
    }

    #[Test]
    public function complex_nested_structure_with_hex_serializes_correctly()
    {
        $data = [
            'user_id' => Hex::fromString('a1b2c3d4', 4),
            'metadata' => [
                'signature' => Hex::fromString('deadbeef', 4),
                'checksum' => Hex::fromString('ff00aa11', 4),
            ],
            'tags' => [
                Hex::fromString('54414731', 4),
                Hex::fromString('54414732', 4),
            ],
        ];

        $json = json_encode($data);
        $decoded = json_decode($json, true);

        $this->assertSame('a1b2c3d4', $decoded['user_id']);
        $this->assertSame('deadbeef', $decoded['metadata']['signature']);
        $this->assertSame('ff00aa11', $decoded['metadata']['checksum']);
        $this->assertSame('54414731', $decoded['tags'][0]); // 'TAG1' as hex
        $this->assertSame('54414732', $decoded['tags'][1]); // 'TAG2' as hex
    }

    #[Test]
    public function hex_object_handles_json_serialize_interface()
    {
        $hex = Hex::fromString('beefdead', 4);

        // Test that Hex implements JsonSerializable if it does
        if ($hex instanceof \JsonSerializable) {
            $result = $hex->jsonSerialize();
            $this->assertSame('beefdead', $result);
        } else {
            // If not implementing JsonSerializable, __toString should be used
            $this->assertSame('beefdead', (string) $hex);
        }
    }

    #[Test]
    public function empty_hex_serializes_correctly()
    {
        $emptyHex = Hex::fromString('', 0);
        $json = json_encode($emptyHex);
        $this->assertSame('""', $json);

        // Test empty hex with fixed size
        $paddedEmptyHex = Hex::fromString('', 4);
        $paddedJson = json_encode($paddedEmptyHex);
        $this->assertSame('"00000000"', $paddedJson);
    }

    #[Test]
    public function large_hex_values_serialize_without_memory_issues()
    {
        // Test with 1KB hex value
        $largeData = str_repeat('ab', 512); // 1KB of hex data
        $hex = Hex::fromString($largeData, 512);

        $memoryBefore = memory_get_usage();
        $json = json_encode($hex);
        $memoryAfter = memory_get_usage();

        $this->assertIsString($json);
        $this->assertStringContainsString($largeData, $json);

        // Memory usage should not be excessive (allow 10x the data size as overhead)
        $memoryIncrease = $memoryAfter - $memoryBefore;
        $this->assertLessThan(strlen($largeData) * 10, $memoryIncrease);
    }
}
