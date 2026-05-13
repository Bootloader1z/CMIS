<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

/**
 * CacheService — Redis-backed caching for dashboard and analytics data.
 *
 * TTLs are intentionally short for operational data (dashboard counts)
 * and longer for reference data (violations list, officers list).
 */
class CacheService
{
    // TTL constants (seconds)
    const TTL_DASHBOARD  = 60;       // 1 minute — live operational data
    const TTL_ANALYTICS  = 300;      // 5 minutes — chart/analytics data
    const TTL_REFERENCE  = 3600;     // 1 hour — violations, officers, departments
    const TTL_SESSION    = 86400;    // 24 hours — user-specific session data

    /**
     * Get or compute a cached value.
     */
    public static function remember(string $key, int $ttl, callable $callback): mixed
    {
        return Cache::remember($key, $ttl, $callback);
    }

    /**
     * Forget a specific cache key.
     */
    public static function forget(string $key): bool
    {
        return Cache::forget($key);
    }

    /**
     * Forget all keys matching a tag (requires Redis).
     */
    public static function forgetTag(string $tag): void
    {
        if (config('cache.default') === 'redis') {
            Cache::tags([$tag])->flush();
        }
    }

    /**
     * Cache dashboard summary counts.
     */
    public static function dashboardCounts(callable $callback): mixed
    {
        return self::remember('dashboard:counts', self::TTL_DASHBOARD, $callback);
    }

    /**
     * Cache analytics chart data.
     */
    public static function analyticsData(string $key, callable $callback): mixed
    {
        return self::remember("analytics:{$key}", self::TTL_ANALYTICS, $callback);
    }

    /**
     * Cache reference data (violations, officers, departments).
     */
    public static function referenceData(string $key, callable $callback): mixed
    {
        return self::remember("ref:{$key}", self::TTL_REFERENCE, $callback);
    }

    /**
     * Invalidate all dashboard caches (call after data mutations).
     */
    public static function invalidateDashboard(): void
    {
        Cache::forget('dashboard:counts');
    }

    /**
     * Invalidate all analytics caches.
     */
    public static function invalidateAnalytics(): void
    {
        foreach (['monthly_vehicle', 'pie_chart', 'date_received', 'chart_data'] as $key) {
            Cache::forget("analytics:{$key}");
        }
    }
}
