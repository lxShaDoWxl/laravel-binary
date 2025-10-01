<?php

namespace ShadowLib\LaravelBinary\Tests;

use PHPUnit\Framework\Attributes\Test;
use ShadowLib\LaravelBinary\Hex;
use ShadowLib\LaravelBinary\HexHelper;

class HexTest extends TestCase
{
    #[Test]
    public function it_normalizes_hex_strings()
    {
        $this->assertSame('', Hex::fromString('', 0)->value());
        $this->assertSame('00', Hex::fromString('0', HexHelper::bytesLengthHex('0'))->value());
        $this->assertSame('0a1b', Hex::fromString('a1b', HexHelper::bytesLengthHex('a1b'))->value());
        $this->assertSame('ffa0', Hex::fromString('FF_A0', HexHelper::bytesLengthHex('FF_A0'))->value());
        $this->assertSame('deadbeef', Hex::fromString("x'deadbeef'", HexHelper::bytesLengthHex("x'deadbeef'"))->value());
        $this->assertSame('cafebabe', Hex::fromString('0xCAFEbabe', HexHelper::bytesLengthHex('0xCAFEbabe'))->value());
    }

    #[Test]
    public function it_creates_from_binary()
    {
        $this->assertSame('414243', Hex::fromBinary('ABC', HexHelper::bytesLength('ABC'))->value());
        $this->assertSame('00ff', Hex::fromBinary("\x00\xFF", HexHelper::bytesLength("\x00\xFF"))->value());
    }

    #[Test]
    public function mysql_grammar_parameter_compiles_hex_literal()
    {
        $hex = Hex::fromString('a1', HexHelper::bytesLengthHex('a1'));
        $grammar = new \ShadowLib\LaravelBinary\Query\Grammars\MySqlGrammar;
        $this->assertSame('UNHEX(?)', $grammar->parameter($hex));
    }
}
