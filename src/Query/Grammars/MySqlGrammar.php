<?php

namespace ShadowLib\LaravelBinary\Query\Grammars;

use Illuminate\Database\Query\Grammars\MySqlGrammar as BaseMySqlGrammar;
use ShadowLib\LaravelBinary\Hex;

class MySqlGrammar extends BaseMySqlGrammar
{
    /**
     * Override parameter handling to support Hex marker.
     */
    public function parameter($value)
    {
        if ($value instanceof Hex) {
            // Use proper parameter binding: UNHEX(?) with bound hex string
            return 'UNHEX(?)';
        }

        return parent::parameter($value);
    }
}
