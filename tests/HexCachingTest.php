<?php

namespace ShadowLib\LaravelBinary\Tests;

use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Test;
use ShadowLib\LaravelBinary\Hex;
use ShadowLib\LaravelBinary\Tests\Fixtures\SimpleModel;

class HexCachingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    #[Test]
    public function model_with_hex_fields_can_be_cached_and_retrieved()
    {
        $model = new SimpleModel;
        $model->id = 1;
        $model->payload = 'deadbeef';

        // Cache the model
        Cache::put('test_model', $model, 60);

        // Retrieve from cache
        $cachedModel = Cache::get('test_model');

        $this->assertInstanceOf(SimpleModel::class, $cachedModel);
        $this->assertSame(1, $cachedModel->id);
        $this->assertInstanceOf(Hex::class, $cachedModel->payload);
        $this->assertSame(str_pad('deadbeef', 255 * 2, '0'), $cachedModel->payload->value());
    }

    #[Test]
    public function hex_object_itself_can_be_cached()
    {
        $hex = Hex::fromString('cafebabe', 4);

        Cache::put('hex_value', $hex, 60);
        $cachedHex = Cache::get('hex_value');

        $this->assertInstanceOf(Hex::class, $cachedHex);
        $this->assertSame('cafebabe', $cachedHex->value());
        $this->assertSame(4, $cachedHex->size());
    }

    #[Test]
    public function model_collection_with_hex_fields_caches_correctly()
    {
        $models = collect([
            tap(new SimpleModel(['id' => 1]), fn ($m) => $m->payload = 'dead'),
            tap(new SimpleModel(['id' => 2]), fn ($m) => $m->payload = 'beef'),
            tap(new SimpleModel(['id' => 3]), fn ($m) => $m->payload = null),
        ]);

        Cache::put('model_collection', $models, 60);
        $cachedCollection = Cache::get('model_collection');

        $this->assertCount(3, $cachedCollection);

        $firstModel = $cachedCollection->first();
        $this->assertInstanceOf(Hex::class, $firstModel->payload);
        $this->assertSame(str_pad('dead', 255 * 2, '0'), $firstModel->payload->value());

        $thirdModel = $cachedCollection->last();
        $this->assertNull($thirdModel->payload);
    }

    #[Test]
    public function cached_model_maintains_hex_functionality_after_retrieval()
    {
        $model = new SimpleModel;
        $model->id = 42;
        $model->payload = '0xff00aa11';

        Cache::put('functional_model', $model, 60);
        $cachedModel = Cache::get('functional_model');

        // Test that the cached model's Hex field still works properly
        $this->assertInstanceOf(Hex::class, $cachedModel->payload);

        // Test modifying the cached model's hex field
        $cachedModel->payload = 'NEWVALUE';
        $this->assertInstanceOf(Hex::class, $cachedModel->payload);
        $this->assertSame(str_pad('4e455756414c5545', 255 * 2, '0'), $cachedModel->payload->value());
    }

    #[Test]
    public function hex_object_serialization_is_cache_friendly()
    {
        $originalHex = Hex::fromString(bin2hex('TESTDATA'), 8);

        // Test serialize/unserialize (what cache drivers typically use)
        $serialized = serialize($originalHex);
        $unserialized = unserialize($serialized);

        $this->assertInstanceOf(Hex::class, $unserialized);
        $this->assertSame($originalHex->value(), $unserialized->value());
        $this->assertSame($originalHex->size(), $unserialized->size());
    }

    #[Test]
    public function cache_tags_work_with_hex_models()
    {
        if (! method_exists(Cache::store(), 'tags')) {
            $this->markTestSkipped('Cache driver does not support tags');
        }

        $model = new SimpleModel;
        $model->id = 100;
        $model->payload = 'TAGGED';

        // Cache with tags
        Cache::tags(['hex-models', 'test-data'])->put('tagged_model', $model, 60);

        // Retrieve via tags
        $cachedModel = Cache::tags(['hex-models', 'test-data'])->get('tagged_model');

        $this->assertInstanceOf(SimpleModel::class, $cachedModel);
        $this->assertInstanceOf(Hex::class, $cachedModel->payload);
        $this->assertSame(str_pad('544147474544', 255 * 2, '0'), $cachedModel->payload->value());

        // Flush by tag
        Cache::tags(['hex-models'])->flush();
        $this->assertNull(Cache::get('tagged_model'));
    }
}
