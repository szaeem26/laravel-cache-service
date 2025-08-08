<?php

use LaravelCacheService\CacheTTL;

namespace LaravelCacheService;

use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;

class CacheService
{
    public static function makeKey($module, $feature, $language, array $params = [])
    {
        $segments = [$module, $feature, $language];
        if (!empty($params)) {
            foreach ($params as $key => $value) {
                if($value){
                    $segments[] = "{$key}={$value}";
                }
            }
        }

        return implode(':', $segments);
    }

    public static function get($key)
    {
        $value = Redis::get($key);
        Log::channel('cache')->info('GET', ['key' => $key]);
        return $value ? json_decode($value, true) : null;
    }

    public static function set($key, $data, $ttl = CacheTTL::DEFAULT, array $tags = [], $etag = null)
    {
        Redis::setex($key, $ttl, json_encode($data));
        Log::channel('cache')->info('SET', ['key' => $key, 'ttl' => $ttl, 'tags' => $tags]);

        if ($etag) {
            Redis::setex($key . ':etag', $ttl, $etag);
        }

        foreach ($tags as $tag) {
            Redis::sadd('tag:' . $tag, $key);
        }
    }

    public static function delete($key)
    {
        Redis::del($key);
        Redis::del($key . ':etag');
        Log::channel('cache')->info('DEL', ['key' => $key]);
    }

    public static function clearTag($tag)
    {
        $keys = Redis::smembers('tag:' . $tag);
        foreach ($keys as $key) {
            self::delete($key);
        }
        Redis::del('tag:' . $tag);
        Log::channel('cache')->info('TAG:DEL', ['tag' => $tag, 'keys' => $keys]);
    }

    public static function getEtag($key)
    {
        return Redis::get($key . ':etag');
    }

    public static function swr($key, $refreshCallback, $ttl)
    {
        $lockKey = 'lock:' . $key . ':swr';
        $acquired = Redis::set($lockKey, 1, 'NX', 'PX', 10000);

        if (!$acquired) {
            return;
        }

        try {
            $newData = call_user_func($refreshCallback);
            if (!empty($newData)) {
                self::set($key, $newData, $ttl);
            }
        } catch (\Exception $e) {
            Log::channel('cache')->error('SWR failed', ['key' => $key, 'error' => $e->getMessage()]);
        } finally {
            Redis::del($lockKey);
        }
    }

    public static function lock($key, $ttl = 10000)
    {
        return Redis::set('lock:' . $key, 1, 'NX', 'PX', $ttl);
    }

    public static function unlock($key)
    {
        Redis::del('lock:' . $key);
    }

    public static function getTagKeys($tag)
    {
        return Redis::smembers('tag:' . $tag);
    }
}
