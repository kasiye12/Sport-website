<?php

namespace App\Services\Api;

use Illuminate\Support\Facades\Cache;

class ApiRateLimiter
{
    private $limits = [
        'sportsdataio' => 1000, // Requests per day
        'football_data' => 10,  // Requests per minute
        'nba' => 100,           // Requests per hour
    ];

    public function checkLimit($api, $threshold = 0.9)
    {
        $key = "api_rate_{$api}_" . date('Ymd');
        $count = Cache::get($key, 0);
        
        if ($count > ($this->limits[$api] * $threshold)) {
            throw new \Exception("API rate limit approaching for {$api}");
        }
        
        Cache::put($key, $count + 1, 86400);
    }

    public function getFallbackData($api, $method, $params)
    {
        return Cache::get("fallback_{$api}_{$method}_" . md5(json_encode($params)));
    }

    public function setFallbackData($api, $method, $params, $data)
    {
        Cache::put("fallback_{$api}_{$method}_" . md5(json_encode($params)), $data, 3600);
    }
}