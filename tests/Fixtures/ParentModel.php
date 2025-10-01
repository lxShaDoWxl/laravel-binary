<?php

namespace ShadowLib\LaravelBinary\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use ShadowLib\LaravelBinary\Casts\HexCast;

/**
 * @property \ShadowLib\LaravelBinary\Hex|null $id Primary key hex marker
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ChildModel> $children
 */
class ParentModel extends Model
{
    protected $table = 'parents';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $guarded = [];

    protected $casts = [
        'id' => HexCast::class.':16',
    ];

    public function children()
    {
        return $this->hasMany(ChildModel::class, 'parent_id', 'id');
    }
}
