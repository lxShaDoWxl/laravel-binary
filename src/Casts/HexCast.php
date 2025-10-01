<?php

namespace ShadowLib\LaravelBinary\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use ShadowLib\LaravelBinary\Hex;

/**
 * Eloquent cast for handling binary columns through the Hex marker.
 *
 * Usage in a model:
 *  protected $casts = [
 *      'payload' => \ShadowLib\LaravelBinary\Casts\HexCast::class,
 *      // or with fixed size in bytes:
 *      // 'payload' => \ShadowLib\LaravelBinary\Casts\HexCast::class.':16',
 *  ];
 *
 * Behaviour:
 *  - get: converts raw binary from DB into a Hex marker (normalized hex string inside).
 *  - set: accepts Hex instance, hex-literal-like strings (e.g. "FFA0", "0xFFA0", "x'FFA0'"),
 *         or raw binary data. It converts the value to Hex so the custom grammar compiles it
 *         into a MySQL hex literal without quoting as text.
 */
final class HexCast implements CastsAttributes
{
    public function __construct(private readonly int $sizeBytes) {}

    /**
     * Transform the attribute from the underlying model values.
     *
     * @param  Model  $model
     * @param  mixed  $value  Raw value from database (usually binary string or null)
     * @param  array<string, mixed>  $attributes
     */
    public function get($model, string $key, $value, array $attributes): ?Hex
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof Hex) {
            if ($this->sizeBytes !== $value->size()) {
                throw new \RuntimeException('Size should be equal to model setting');
            }

            return $value;
        }
        if (! ctype_xdigit($value)) {

            return Hex::fromBinary((string) $value, $this->sizeBytes);
        }

        // Value from DB is raw binary bytes; convert to Hex marker
        return Hex::fromString((string) $value, $this->sizeBytes);
    }

    /**
     * Prepare the given value for storage.
     *
     * @param  Model  $model
     * @param  mixed  $value  Incoming value from application layer
     * @param  array<string, mixed>  $attributes
     */
    public function set($model, string $key, $value, array $attributes): ?Hex
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof Hex) {
            // Respect existing Hex, but if size specified in cast and missing, re-wrap to enforce size
            if ($this->sizeBytes !== $value->size()) {
                throw new \RuntimeException('Size should be equal to model setting');
            }

            return $value;
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            // If looks like hex or hex-literal, normalize via fromString
            if ($trimmed !== '' && (
                preg_match('/^[0-9A-Fa-f_ ]+$/', $trimmed) ||
                str_starts_with($trimmed, '0x') || str_starts_with($trimmed, '0X') ||
                preg_match("/^[xX]'[0-9A-Fa-f]+'$/", $trimmed)
            )) {
                return Hex::fromString($trimmed, $this->sizeBytes);
            }

            // Otherwise treat as raw binary bytes
            return Hex::fromBinary($value, $this->sizeBytes);
        }
        // For other scalar types (e.g. integers) cast to string and try as hex
        if (is_int($value)) {
            return Hex::fromString(dechex($value), $this->sizeBytes);
        }

        // Fallback: cast to string as raw binary
        return Hex::fromBinary((string) $value, $this->sizeBytes);
    }
}
