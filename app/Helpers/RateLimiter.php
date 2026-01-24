<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RateLimiter
{
    /**
     * Check if a request is allowed based on rate limits
     *
     * @param string $key Unique identifier for the rate limit
     * @param int $maxRequests Maximum requests allowed
     * @param int $decaySeconds Time window in seconds
     * @return bool True if request is allowed, false if rate limited
     */
    public static function check(string $key, int $maxRequests, int $decaySeconds): bool
    {
        $cacheKey = "rate_limit_{$key}_" . date('YmdH'); // Hourly cache key
        
        $requests = Cache::get($cacheKey, []);
        $now = microtime(true);
        
        // Clean old requests outside the decay window
        $requests = array_filter($requests, function($time) use ($now, $decaySeconds) {
            return ($now - $time) < $decaySeconds;
        });
        
        // Count current requests
        $requestCount = count($requests);
        
        if ($requestCount >= $maxRequests) {
            Log::warning("Rate limit exceeded for {$key}: {$requestCount}/{$maxRequests} requests");
            return false;
        }
        
        // Add current request
        $requests[] = $now;
        Cache::put($cacheKey, $requests, $decaySeconds);
        
        return true;
    }
    
    /**
     * Wait if needed to respect rate limits
     *
     * @param string $key Unique identifier
     * @param int $maxRequests Maximum requests per minute (default: 10 for free tier)
     * @param int $decaySeconds Time window (default: 60 seconds)
     * @return void
     */
    public static function waitIfNeeded(string $key, int $maxRequests = 10, int $decaySeconds = 60): void
    {
        $cacheKey = "rate_limit_{$key}_last";
        $lastRequest = Cache::get($cacheKey);
        
        if ($lastRequest) {
            $elapsed = microtime(true) - $lastRequest;
            $minimumWait = $decaySeconds / $maxRequests; // Seconds between requests
            
            if ($elapsed < $minimumWait) {
                $waitTime = ceil($minimumWait - $elapsed);
                
                if ($waitTime > 0) {
                    Log::info("Rate limiting: Waiting {$waitTime} seconds for {$key}");
                    sleep($waitTime);
                }
            }
        }
        
        Cache::put($cacheKey, microtime(true), $decaySeconds);
    }
    
    /**
     * Get remaining requests for a key
     *
     * @param string $key
     * @param int $maxRequests
     * @param int $decaySeconds
     * @return array
     */
    public static function getStatus(string $key, int $maxRequests = 10, int $decaySeconds = 60): array
    {
        $cacheKey = "rate_limit_{$key}_" . date('YmdH');
        $requests = Cache::get($cacheKey, []);
        
        $now = microtime(true);
        $requests = array_filter($requests, function($time) use ($now, $decaySeconds) {
            return ($now - $time) < $decaySeconds;
        });
        
        $requestCount = count($requests);
        $remaining = max(0, $maxRequests - $requestCount);
        
        return [
            'key' => $key,
            'current' => $requestCount,
            'max' => $maxRequests,
            'remaining' => $remaining,
            'percentage' => ($requestCount / $maxRequests) * 100,
            'reset_in' => $decaySeconds - ($now - (min($requests) ?? $now)),
        ];
    }
    
    /**
     * Check API-specific rate limits for Football-Data.org
     *
     * @return bool
     */
    public static function checkFootballDataApi(): bool
    {
        $apiKey = config('services.football_data.api_key');
        $cacheKey = "football_data_api_rate_limit_{$apiKey}";
        
        // Free tier: 10 requests per minute
        return self::check($cacheKey, 10, 60);
    }
    
    /**
     * Wait for Football-Data.org API rate limits
     *
     * @return void
     */
    public static function waitForFootballDataApi(): void
    {
        $apiKey = config('services.football_data.api_key');
        self::waitIfNeeded("football_data_api_{$apiKey}", 10, 60);
    }
    
    /**
     * Clear rate limit for a specific key
     *
     * @param string $key
     * @return void
     */
    public static function clear(string $key): void
    {
        $cacheKey = "rate_limit_{$key}_" . date('YmdH');
        Cache::forget($cacheKey);
        
        $lastRequestKey = "rate_limit_{$key}_last";
        Cache::forget($lastRequestKey);
        
        Log::info("Rate limit cleared for {$key}");
    }
    
    /**
     * Get all active rate limits
     *
     * @return array
     */
    public static function getAllStatuses(): array
    {
        $keys = [
            'football_data_api' => ['max' => 10, 'decay' => 60],
            'live_sync' => ['max' => 2, 'decay' => 30],
            'match_sync' => ['max' => 1, 'decay' => 6],
            'standings_sync' => ['max' => 1, 'decay' => 60],
        ];
        
        $statuses = [];
        foreach ($keys as $key => $config) {
            $apiKey = config('services.football_data.api_key');
            $fullKey = ($key === 'football_data_api') ? "{$key}_{$apiKey}" : $key;
            
            $statuses[$key] = self::getStatus(
                $fullKey,
                $config['max'],
                $config['decay']
            );
        }
        
        return $statuses;
    }
}