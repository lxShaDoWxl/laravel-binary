<?php

namespace ShadowLib\LaravelBinary\Tests;

use PHPUnit\Framework\Attributes\Test;
use ShadowLib\LaravelBinary\Hex;
use ShadowLib\LaravelBinary\Tests\Fixtures\SimpleModel;

class HexCastTest extends TestCase
{
    #[Test]
    public function set_accepts_various_inputs_and_stores_hex_marker()
    {
        $m = new SimpleModel;

        $m->payload = null;
        $this->assertNull($m->getAttributes()['payload'] ?? null);

        $hex = Hex::fromString('a1', 255);
        $m->payload = $hex;
        $this->assertSame($hex, $m->getAttributes()['payload']);

        $m->payload = '0x0f';
        $this->assertInstanceOf(Hex::class, $m->getAttributes()['payload']);
        $this->assertSame(str_pad('0f', 255 * 2, '0'), $m->getAttributes()['payload']->value());

        $m->payload = "x'BEEF'";
        $this->assertSame(str_pad('beef', 255 * 2, '0'), $m->getAttributes()['payload']->value());

        $m->payload = 'de ad be ef';
        $this->assertSame(str_pad('deadbeef', 255 * 2, '0'), $m->getAttributes()['payload']->value());

        $m->payload = "\x00\xFF";
        $this->assertSame(str_pad('00ff', 255 * 2, '0'), $m->getAttributes()['payload']->value());

        $m->payload = 255;
        $this->assertSame(str_pad('ff', 255 * 2, '0'), $m->getAttributes()['payload']->value());
    }

    #[Test]
    public function get_wraps_database_binary_bytes_into_hex()
    {
        $m = new SimpleModel;
        // Simulate raw database attributes
        $m->setRawAttributes(['payload' => "\xDE\xAD\xBE\xEF"], true);

        $val = $m->payload; // triggers cast get()
        $this->assertInstanceOf(Hex::class, $val);
        $this->assertSame(str_pad('deadbeef', 255 * 2, '0'), $val->value());
    }
}
