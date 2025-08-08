<?php

namespace Tests;

use App\Services\CacheService;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class CacheServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Redis::flushdb(); // Clear Redis database before each test
    }

    public function testMakeKey()
    {
        $key = CacheService::makeKey('module', 'feature', 'context', 'v1');
        $this->assertEquals('module:v1:feature:context', $key);
    }

    public function testSetAndGet()
    {
        CacheService::set('test:key', ['foo' => 'bar'], 3600);
        $value = CacheService::get('test:key');
        $this->assertEquals(['foo' => 'bar'], $value);
    }

    public function testDelete()
    {
        CacheService::set('test:key', ['foo' => 'bar']);
        CacheService::delete('test:key');
        $value = CacheService::get('test:key');
        $this->assertNull($value);
    }

    public function testClearTag()
    {
        CacheService::set('test:key1', ['foo' => 'bar'], 3600, ['tag1']);
        CacheService::set('test:key2', ['baz' => 'qux'], 3600, ['tag1']);
        
        CacheService::clearTag('tag1');
        
        $value1 = CacheService::get('test:key1');
        $value2 = CacheService::get('test:key2');
        
        $this->assertNull($value1);
        $this->assertNull($value2);
    }

    public function testGetEtag()
    {
        CacheService::set('test:key', ['foo' => 'bar'], 3600, [], 'etag123');
        $etag = CacheService::getEtag('test:key');
        $this->assertEquals('etag123', $etag);
    }

    public function testSWR()
    {
        CacheService::set('test:key', ['foo' => 'bar'], 3600);
        
        CacheService::swr('test:key', function () {
            return ['foo' => 'baz'];
        }, 3600);
        
        $value = CacheService::get('test:key');
        $this->assertEquals(['foo' => 'baz'], $value);
    }

    public function testLockAndUnlock()
    {
        $lockAcquired = CacheService::lock('test:lock');
        $this->assertTrue($lockAcquired);

        CacheService::unlock('test:lock');
        $this->assertNull(Redis::get('lock:test:lock'));
    }
}