<?php

namespace App\Services\Monitoring;

use Illuminate\Support\Facades\Cache;

class ApiPerformanceMonitor
{
    private $metrics = [];

    public function startRequest($api, $endpoint)
    {
        $this->metrics[$api][$endpoint] = [
            'start' => microtime(true),
            'success' => false,
            'response_time' => null,
        ];
    }

    public function endRequest($api, $endpoint, $success = true)
    {
        if (!isset($this->metrics[$api][$endpoint])) {
            return;
        }

        $end = microtime(true);
        $responseTime = round(($end - $this->metrics[$api][$endpoint]['start']) * 1000, 2);

        $this->metrics[$api][$endpoint]['success'] = $success;
        $this->metrics[$api][$endpoint]['response_time'] = $responseTime;

        $this->storeMetrics($api, $endpoint, $responseTime, $success);
    }

    private function storeMetrics($api, $endpoint, $responseTime, $success)
    {
        $key = "api_metrics_{$api}_{$endpoint}_" . date('Ymd');
        
        $metrics = Cache::get($key, [
            'total_requests' => 0,
            'successful_requests' => 0,
            'total_response_time' => 0,
            'avg_response_time' => 0,
        ]);

        $metrics['total_requests']++;
        $metrics['total_response_time'] += $responseTime;
        
        if ($success) {
            $metrics['successful_requests']++;
        }

        $metrics['avg_response_time'] = 
            $metrics['total_response_time'] / $metrics['total_requests'];

        Cache::put($key, $metrics, 86400 * 7); // Keep for 7 days
    }

    public function getMetrics($api = null)
    {
        if ($api) {
            return Cache::get("api_metrics_{$api}_summary", []);
        }

        $allMetrics = [];
        $today = date('Ymd');
        
        foreach (['sportsdataio', 'football_data', 'nba'] as $apiName) {
            $key = "api_metrics_{$apiName}_summary";
            $allMetrics[$apiName] = Cache::get($key, []);
        }

        return $allMetrics;
    }

    public function generateReport()
    {
        $report = [
            'date' => now()->toDateString(),
            'apis' => [],
            'health_score' => 0,
        ];

        $totalScore = 0;
        $apiCount = 0;

        foreach ($this->getMetrics() as $api => $metrics) {
            if (empty($metrics)) continue;

            $successRate = ($metrics['successful_requests'] / $metrics['total_requests']) * 100;
            $avgResponseTime = $metrics['avg_response_time'];
            
            $score = $this->calculateHealthScore($successRate, $avgResponseTime);
            
            $report['apis'][$api] = [
                'success_rate' => round($successRate, 2),
                'avg_response_time' => round($avgResponseTime, 2),
                'total_requests' => $metrics['total_requests'],
                'health_score' => $score,
            ];

            $totalScore += $score;
            $apiCount++;
        }

        $report['health_score'] = $apiCount > 0 ? round($totalScore / $apiCount, 2) : 100;

        return $report;
    }

    private function calculateHealthScore($successRate, $responseTime)
    {
        $successScore = min(100, $successRate);
        $responseScore = max(0, 100 - ($responseTime / 10));
        
        return ($successScore * 0.7) + ($responseScore * 0.3);
    }
}