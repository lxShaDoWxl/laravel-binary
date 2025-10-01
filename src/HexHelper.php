<?php

declare(strict_types=1);

namespace ShadowLib\LaravelBinary;

final class HexHelper
{
    /** @var array<int,string> */
    private static array $zeroCache = [];

    public static function zeros(int $count): string
    {
        // micro-cache для часто встречающихся длин
        return self::$zeroCache[$count] ??= str_repeat('0', $count);
    }

    public static function addPadding(string $string, int $length): string
    {
        $targetLen = $length * 2; // hex chars
        $len = strlen($string);
        if ($len === $targetLen) {
            return $string;
        }
        if ($len < $targetLen) {
            return $string.HexHelper::zeros($targetLen - $len);
        }

        return $string;
    }

    /**
     * Кол-во байт у бинарной строки (raw bytes).
     */
    public static function bytesLength(string $bytes): int
    {
        return strlen($bytes);
    }

    /**
     * Кол-во байт у hex-строки (без префиксов; пробелы/подчёркивания допустимы).
     */
    public static function bytesLengthHex(string $hex): int
    {
        $v = trim($hex);
        $len = strlen($v);
        if ($len >= 3 && ($v[0] === 'x' || $v[0] === 'X') && $v[1] === "'" && $v[$len - 1] === "'") {
            $v = substr($v, 2, $len - 3);
        } elseif ($len >= 2 && $v[0] === '0' && ($v[1] === 'x' || $v[1] === 'X')) {
            $v = substr($v, 2);
        }
        if (strpbrk($v, ' _') !== false) {
            $v = str_replace([' ', '_'], '', $v);
        }
        if ($v === '') {
            return 0;
        }
        $len = strlen($v);
        if (($len & 1) === 1) {
            $len += 1;
        }

        return intdiv($len, 2);
    }
}
