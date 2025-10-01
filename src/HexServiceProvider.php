<?php

namespace ShadowLib\LaravelBinary;

use Illuminate\Database\Connectors\MySqlConnector;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Database\Schema\Grammars\Grammar;
use Illuminate\Support\Fluent;
use Illuminate\Support\ServiceProvider;

class HexServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Register a custom driver `mysql-hex` that uses our MySqlConnection
        $this->app['db']->extend('mysql-hex', function ($config, $name) {
            $connector = new MySqlConnector;
            $pdo = $connector->connect($config);

            $database = $config['database'] ?? null;
            $prefix = $config['prefix'] ?? '';

            return new MySqlConnection($pdo, $database, $prefix, $config);
        });

        Grammar::macro('typeBinaryFixed', function (Fluent $column) {
            return match (class_basename(static::class)) {
                'MySqlGrammar' => sprintf('binary(%d)', $column->length ?? 16),
                'PostgresGrammar' => 'bytea',
                'SQLiteGrammar' => 'blob(256)',
                default => throw new \RuntimeException('unsupported binary type')
            };
        });

        Blueprint::macro('binaryFixed', function ($column): ColumnDefinition {
            /** @var \Illuminate\Database\Schema\Blueprint $this */
            return $this->addColumn('binaryFixed', $column);
        });
    }
}
