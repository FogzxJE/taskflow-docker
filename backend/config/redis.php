<?php
function getRedis() {
    static $redis = null;
    if ($redis !== null) return $redis;
    try {
        $redis = new Redis();
        $redis->connect(
            getenv('REDIS_HOST') ?: 'redis',
            getenv('REDIS_PORT') ?: 6379
        );
        return $redis;
    } catch (Exception $e) {
        error_log("Redis connect failed: " . $e->getMessage());
        return null;
    }
}

function cacheGet(string $key) {
    $redis = getRedis();
    if (!$redis) return null;
    try {
        $val = $redis->get($key);
        return $val ? json_decode($val, true) : null;
    } catch (Exception $e) { return null; }
}

function cacheSet(string $key, $value, int $ttl = 30) {
    $redis = getRedis();
    if (!$redis) return;
    try { $redis->setEx($key, $ttl, json_encode($value)); }
    catch (Exception $e) { /* silent */ }
}

function cacheDel(string $key) {
    $redis = getRedis();
    if (!$redis) return;
    try { $redis->del($key); }
    catch (Exception $e) { /* silent */ }
}

function cacheDelPattern(string $pattern) {
    $redis = getRedis();
    if (!$redis) return;
    try {
        $keys = $redis->keys($pattern);
        if (!empty($keys)) $redis->del($keys);
    } catch (Exception $e) { /* silent */ }
}
