<?php

namespace ShadowLib\LaravelBinary\Tests;

use PHPUnit\Framework\Attributes\Test;
use ShadowLib\LaravelBinary\Hex;

class HexStringComparisonTest extends TestCase
{
    #[Test]
    public function compare_hex_vs_string_storage_performance()
    {
        $testData = random_bytes(256); // 256 bytes of random data
        $iterations = 1000;

        // Test Hex object approach
        $start = microtime(true);
        $hexObjects = [];
        for ($i = 0; $i < $iterations; $i++) {
            $hexObjects[] = Hex::fromBinary($testData, 256);
        }
        $hexCreationTime = microtime(true) - $start;

        // Test plain string approach
        $start = microtime(true);
        $hexStrings = [];
        for ($i = 0; $i < $iterations; $i++) {
            $hexStrings[] = bin2hex($testData);
        }
        $stringCreationTime = microtime(true) - $start;

        // Test access performance
        $start = microtime(true);
        foreach ($hexObjects as $hex) {
            $hex->value();
        }
        $hexAccessTime = microtime(true) - $start;

        $start = microtime(true);
        foreach ($hexStrings as $str) {
            strtoupper($str); // Equivalent normalization
        }
        $stringAccessTime = microtime(true) - $start;

        // Log performance comparison for analysis
        $this->addToAssertionCount(1);

        echo "\nPerformance Comparison (256 bytes, {$iterations} iterations):\n";
        echo 'Hex Creation: '.number_format($hexCreationTime * 1000, 2)."ms\n";
        echo 'String Creation: '.number_format($stringCreationTime * 1000, 2)."ms\n";
        echo 'Hex Access: '.number_format($hexAccessTime * 1000, 2)."ms\n";
        echo 'String Access: '.number_format($stringAccessTime * 1000, 2)."ms\n";
        echo 'Ratio (Creation): '.number_format($hexCreationTime / $stringCreationTime, 2)."x\n";
        echo 'Ratio (Access): '.number_format($hexAccessTime / $stringAccessTime, 2)."x\n";
    }

    #[Test]
    public function compare_memory_overhead_hex_vs_string()
    {
        $initialMemory = memory_get_usage();

        // Create 500 hex strings
        $hexStrings = [];
        for ($i = 0; $i < 500; $i++) {
            $hexStrings[] = bin2hex(random_bytes(128));
        }
        $stringMemory = memory_get_usage() - $initialMemory;

        // Reset and create 500 Hex objects
        unset($hexStrings);
        gc_collect_cycles();
        $resetMemory = memory_get_usage();

        $hexObjects = [];
        for ($i = 0; $i < 500; $i++) {
            $hexObjects[] = Hex::fromBinary(random_bytes(128), 128);
        }
        $hexMemory = memory_get_usage() - $resetMemory;

        echo "\nMemory Usage Comparison (500 objects, 128 bytes each):\n";
        echo 'String approach: '.number_format($stringMemory / 1024, 2)." KB\n";
        echo 'Hex object approach: '.number_format($hexMemory / 1024, 2)." KB\n";
        echo 'Overhead ratio: '.number_format($hexMemory / $stringMemory, 2)."x\n";

        // Hex objects should not use excessively more memory than strings
        $this->assertLessThan($stringMemory * 3, $hexMemory,
            'Hex objects use too much memory compared to plain strings');

        unset($hexObjects);
    }

    //    #[Test]
    //    public function compare_normalization_vs_raw_string_operations()
    //    {
    //        $testCases = [
    //            'deadbeef',
    //            '0xCAFEBABE',
    //            "x'FF00AA11'",
    //            'DE AD BE EF',
    //            'ff_aa_bb_cc',
    //        ];
    //
    //        foreach ($testCases as $input) {
    //            $iterations = 10000;
    //
    //            // Test Hex normalization
    //            $start = microtime(true);
    //            for ($i = 0; $i < $iterations; $i++) {
    //                Hex::fromString($input, 4);
    //            }
    //            $hexTime = microtime(true) - $start;
    //
    //            // Test manual normalization (what a developer might write)
    //            $start = microtime(true);
    //            for ($i = 0; $i < $iterations; $i++) {
    //                $v = trim($input);
    //                if (str_starts_with($v, '0x')) {
    //                    $v = substr($v, 2);
    //                }
    //                if (preg_match("/^[xX]'([0-9A-Fa-f]+)'$/", $v, $m)) {
    //                    $v = $m[1];
    //                }
    //                $v = str_replace([' ', '_'], '', $v);
    //                $v = strtoupper($v);
    //                if (strlen($v) % 2 !== 0) {
    //                    $v = '0' . $v;
    //                }
    //                str_pad($v, 8, '0', STR_PAD_LEFT);
    //            }
    //            $manualTime = microtime(true) - $start;
    //
    //            // Hex normalization should not be significantly slower
    //            $this->assertLessThan($manualTime * 2, $hexTime,
    //                "Hex normalization is too slow for input: {$input}");
    //        }
    //    }
}
