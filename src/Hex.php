<?php

declare(strict_types=1);

namespace ShadowLib\LaravelBinary;

use InvalidArgumentException;

/**
 * Marker object to indicate that the contained string should be treated
 * as a MySQL hex literal. The value may be provided as:
 *   - raw hex bytes string (e.g. "FFA0")
 *   - prefixed with 0x (e.g. "0xFFA0")
 *   - prefixed with x'..' or X'..' (e.g. "x'FFA0'")
 * Optionally, a byte-size can be specified to enforce/pad to a fixed length.
 */
final class Hex implements \JsonSerializable
{
    private string $hex;

    private int $sizeBytes; // desired size in bytes (null = flexible)

    private function __construct(string $normalized, int $sizeBytes)
    {
        $this->hex = $this->applySize($normalized, $sizeBytes);
        $this->sizeBytes = $sizeBytes;
    }

    /**
     * Create a Hex marker from a hex string.
     *
     * @param  string  $hex  Hex string (with or without 0x / x'..' prefixes)
     * @param  int  $sizeBytes  Desired fixed size in bytes (pads with leading zeros; throws if input exceeds the size)
     */
    public static function fromString(string $hex, int $sizeBytes): self
    {
        $normalized = self::normalize($hex);

        return new self($normalized, $sizeBytes);
    }

    /**
     * Create a Hex marker from binary data (bytes).
     *
     * @param  string  $bytes  Raw binary bytes
     * @param  int  $sizeBytes  Desired fixed size in bytes (pads with leading zeros; throws if input exceeds the size)
     */
    public static function fromBinary(string $bytes, int $sizeBytes): self
    {
        return new self(bin2hex($bytes), $sizeBytes);
    }

    /**
     * Get the normalized hex string (no prefix, uppercase A-F, even length).
     */
    public function value(): string
    {
        return $this->hex;
    }

    /**
     * Get the configured size in bytes (null if not set).
     */
    public function size(): ?int
    {
        return $this->sizeBytes;
    }

    private static function normalize(string $value): string
    {
        $v = trim($value);
        $len = strlen($v);
        if ($len >= 3 && ($v[0] === 'x' || $v[0] === 'X') && $v[1] === "'" && $v[$len - 1] === "'") {
            $v = substr($v, 2, $len - 3); // содержимое между X'...'
        } elseif ($len >= 2 && $v[0] === '0' && ($v[1] === 'x' || $v[1] === 'X')) {
            $v = substr($v, 2);
        }
        // Удаляем разделители (делаем замену только при необходимости)
        if (strpbrk($v, ' _') !== false) {
            $v = str_replace([' ', '_'], '', $v);
        }
        if ($v === '') {
            return '';
        }
        if (! ctype_xdigit($v)) {
            throw new InvalidArgumentException('Hex contains non-hex digits');
        }
        // Дополнение до чётной длины, если надо
        if ((strlen($v) & 1) === 1) {
            $v = '0'.$v;
        }
        if (strpbrk($v, 'ABCDEF') !== false) {
            return strtr($v, 'ABCDEF', 'abcdef');
        }

        return $v;
    }

    private function applySize(string $hex, int $sizeBytes): string
    {
        if ($sizeBytes < 0) {
            throw new InvalidArgumentException('Size must be non-negative');
        }
        $targetLen = $sizeBytes * 2;
        $len = strlen($hex);
        if ($len === $targetLen) {
            return $hex;
        }
        if ($len < $targetLen) {
            return $hex.HexHelper::zeros($targetLen - $len);
        }
        throw new InvalidArgumentException("Hex value exceeds the specified size of {$sizeBytes} bytes");
    }

    public function __toString(): string
    {
        return $this->value();
    }

    public function jsonSerialize(): mixed
    {
        return $this->value();
    }
}
