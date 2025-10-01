<?php

namespace ShadowLib\LaravelBinary\Tests;

use PHPUnit\Framework\Attributes\Test;
use ShadowLib\LaravelBinary\Hex;
use ShadowLib\LaravelBinary\HexHelper;

class HexPerformanceTest extends TestCase
{
    #[Test]
    public function benchmark_large_binary_data_creation()
    {
        $sizes = [1024, 4096, 16384, 65536]; // 1KB, 4KB, 16KB, 64KB

        foreach ($sizes as $size) {
            $binaryData = random_bytes($size);

            $start = microtime(true);
            for ($i = 0; $i < 100; $i++) {
                Hex::fromBinary($binaryData, $size);
            }
            $hexTime = microtime(true) - $start;

            $start = microtime(true);
            for ($i = 0; $i < 100; $i++) {
                bin2hex($binaryData);
            }
            $nativeTime = microtime(true) - $start;

            // Hex creation should not be significantly slower than native bin2hex
            // Allow up to 5x slower (arbitrary threshold for this test)
            $this->assertLessThan($nativeTime * 5, $hexTime,
                "Hex creation for {$size} bytes is too slow compared to native bin2hex");
        }
    }

    //    #[Test]
    //    public function benchmark_hex_string_normalization()
    //    {
    //        $testCases = [
    //            '0x' . str_repeat('DEADBEEF', 128), // 4KB hex string with prefix
    //            "x'" . str_repeat('CAFEBABE', 256) . "'", // 8KB hex string with X'' format
    //            str_repeat('FF AA BB CC ', 512), // 2.5KB hex string with spaces
    //        ];
    //
    //        foreach ($testCases as $hexString) {
    //            $expectedSize = HexHelper::bytesLengthHex($hexString);
    //
    //            $start = microtime(true);
    //            for ($i = 0; $i < 1000; $i++) {
    //                Hex::fromString($hexString, $expectedSize);
    //            }
    //            $hexTime = microtime(true) - $start;
    //
    //            $start = microtime(true);
    //            for ($i = 0; $i < 1000; $i++) {
    //                // Simulate basic string cleaning operations
    //                $cleaned = str_replace([' ', '_'], '', trim($hexString));
    //                if (str_starts_with($cleaned, '0x')) {
    //                    $cleaned = substr($cleaned, 2);
    //                }
    //                strtoupper($cleaned);
    //            }
    //            $basicTime = microtime(true) - $start;
    //
    //            // Hex normalization should not be excessively slower than basic string operations
    //            $this->assertLessThan($basicTime * 3, $hexTime,
    //                "Hex normalization is too slow for string length: " . strlen($hexString));
    //        }
    //    }

    #[Test]
    public function benchmark_memory_usage_with_large_hex_values()
    {
        $initialMemory = memory_get_usage();

        $hexObjects = [];
        $size = 1024; // 1KB per object

        // Create 100 Hex objects with 1KB each
        for ($i = 0; $i < 100; $i++) {
            $hexObjects[] = Hex::fromBinary(random_bytes($size), $size);
        }

        $peakMemory = memory_get_peak_usage();
        $memoryUsed = $peakMemory - $initialMemory;

        // Each Hex object should not use excessive memory
        // Rough estimate: 100 objects * 1KB data + some overhead should be < 500KB
        $this->assertLessThan(500 * 1024, $memoryUsed,
            'Memory usage for Hex objects is excessive: '.($memoryUsed / 1024).' KB');

        unset($hexObjects);
    }

    //    #[Test]
    //    public function benchmark_hex_value_access_performance()
    //    {
    //        $hex = Hex::fromBinary(random_bytes(1024), 1024);
    //
    //        $start = microtime(true);
    //        for ($i = 0; $i < 10000; $i++) {
    //            $hex->value();
    //        }
    //        $accessTime = microtime(true) - $start;
    //
    //        // Value access should be very fast (cached internally)
    //        $this->assertLessThan(0.1, $accessTime,
    //            "Hex value() access is too slow: {$accessTime}s for 10000 calls");
    //    }
}
