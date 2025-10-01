<?php

namespace ShadowLib\LaravelBinary\Tests;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use ShadowLib\LaravelBinary\HexServiceProvider;
use ShadowLib\LaravelBinary\Query\Grammars\MySqlGrammar as CustomMySqlGrammar;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [HexServiceProvider::class];
    }

    protected function defineEnvironment($app)
    {
        // Configure MySQL connection using environment variables defined in phpunit.xml.dist
        $app['config']->set('database.default', env('DB_CONNECTION', 'mysql'));
        $app['config']->set('database.connections.mysql', [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', 3306),
            'database' => env('DB_DATABASE', 'testbench'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => 'utf8mb4',
            'collation' => 'utf8mb4_unicode_ci',
            'prefix' => '',
            'strict' => true,
            'engine' => null,
        ]);

        $packageRoot = dirname(__DIR__);
        $storage = $packageRoot.'/tests/runtime';
        if (! is_dir($storage.'/logs')) {
            @mkdir($storage.'/logs', 0777, true);
        }
        $app['config']->set('logging.channels.sql', [
            'driver' => 'single',
            'path' => $storage.'/logs/sql_test.log',
            'level' => 'debug',
        ]);

        $app['config']->set('logging.default', 'stack');
        $app['config']->set('logging.channels.stack.channels', ['single', 'sql']);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Replace the query grammar on the default connection so parameter() will output UNHEX(?) binding for Hex values.
        /** @var Connection $connection */
        $connection = $this->app['db']->connection();
        $connection->enableQueryLog();
        $connection->listen(function ($query) {
            // $query->sql contains SQL with placeholders; $query->bindings are the values.
            Log::debug('[SQL]', [
                'sql' => $query->sql,
                'bindings' => $query->bindings,
                'time_ms' => $query->time,
            ]);
        });
        $connection->setQueryGrammar(new CustomMySqlGrammar);

        // Reset and rebuild schema at the START of each test so that data remains available after test execution.
        $this->rollbackSchema();
        $this->migrateSchema();
    }

    protected function tearDown(): void
    {
        // Do not drop schema here — keep DB state after test to allow debugging on failures.
        parent::tearDown();
    }

    protected function migrateSchema(): void
    {
        // parents table
        if (! Schema::hasTable('parents')) {
            Schema::create('parents', function (Blueprint $table) {
                $table->binaryFixed('id', 16);
                $table->primary('id');
                $table->timestamps();
            });
        }

        // children table
        if (! Schema::hasTable('children')) {
            Schema::create('children', function (Blueprint $table) {
                $table->increments('id');
                $table->binaryFixed('parent_id', 16)->nullable()->index();
                $table->timestamps();
            });
        }

        // docs table
        if (! Schema::hasTable('docs')) {
            Schema::create('docs', function (Blueprint $table) {
                $table->increments('id');
                $table->binaryFixed('payload', 255)->nullable();
            });
        }
    }

    protected function rollbackSchema(): void
    {
        Schema::dropIfExists('children');
        Schema::dropIfExists('parents');
        Schema::dropIfExists('docs');
    }
}
