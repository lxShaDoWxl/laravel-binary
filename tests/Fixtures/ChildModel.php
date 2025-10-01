<?php

namespace ShadowLib\LaravelBinary\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use ShadowLib\LaravelBinary\Casts\HexCast;

/**
 * @property int $id
 * @property \ShadowLib\LaravelBinary\Hex|null $parent_id Foreign key hex marker
 * @property-read ParentModel|null $parent
 */
class ChildModel extends Model
{
    protected $table = 'children';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $guarded = [];

    protected $casts = [
        'parent_id' => HexCast::class.':16',
    ];

    public function parent()
    {
        return $this->belongsTo(ParentModel::class, 'parent_id', 'id');
    }
}
