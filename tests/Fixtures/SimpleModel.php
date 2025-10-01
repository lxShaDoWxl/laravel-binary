<?php

namespace ShadowLib\LaravelBinary\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use ShadowLib\LaravelBinary\Casts\HexCast;

/**
 * @property \ShadowLib\LaravelBinary\Hex|null $payload
 */
class SimpleModel extends Model
{
    protected $table = 'docs';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'payload' => HexCast::class.':255',
    ];
}
