<?php

namespace ShadowLib\LaravelBinary;

use Illuminate\Database\MySqlConnection as BaseMySqlConnection;
use ShadowLib\LaravelBinary\Query\Grammars\MySqlGrammar as CustomMySqlGrammar;

class MySqlConnection extends BaseMySqlConnection
{
    /**
     * @return \Illuminate\Database\Grammar|\Illuminate\Database\Query\Grammars\MySqlGrammar
     */
    protected function getDefaultQueryGrammar()
    {
        ($grammar = new CustomMySqlGrammar)->setConnection($this);

        return $this->withTablePrefix($grammar);
    }
}
