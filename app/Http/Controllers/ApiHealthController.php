<?php

namespace App\Http\Controllers;

use App\Services\Monitoring\ApiPerformanceMonitor;
use App\Services\Api\SportsDataIOService;
use App\Services\Api\FootballDataService;

class ApiHealthController extends Controller
{
    public function dashboard()
    {
        $monitor = new ApiPerformanceMonitor();
        
        return view('admin.api-health', [
            'report' => $monitor->generateReport(),
            'apiStatus' => $this->checkApiStatus(),
            'cacheStatus' => $this->checkCacheStatus(),
            'databaseStatus' => $this->checkDatabaseStatus(),
        ]);
    }

    public function checkApiStatus()
    {
        $apis = [
            'SportsDataIO' => new SportsDataIOService(),
            'FootballData' => new FootballDataService(),
        ];

        $status = [];

        foreach ($apis as $name => $service) {
            try {
                $start = microtime(true);
                
                // Test a simple endpoint
                if ($name === 'SportsDataIO') {
                    $service->getNbaGames(date('Y-m-d', strtotime('-1 day')));
                } else {
                    $service->getCompetitions();
                }
                
                $responseTime = round((microtime(true) - $start) * 1000, 2);
                
                $status[$name] = [
                    'status' => 'healthy',
                    'response_time' => $responseTime,
                    'last_check' => now()->toDateTimeString(),
                ];
            } catch (\Exception $e) {
                $status[$name] = [
                    'status' => 'unhealthy',
                    'error' => $e->getMessage(),
                    'last_check' => now()->toDateTimeString(),
                ];
            }
        }

        return $status;
    }

    public function checkCacheStatus()
    {
        try {
            $start = microtime(true);
            Cache::put('health_check', 'ok', 10);
            $value = Cache::get('health_check');
            $responseTime = round((microtime(true) - $start) * 1000, 2);

            return [
                'status' => $value === 'ok' ? 'healthy' : 'unhealthy',
                'response_time' => $responseTime,
                'driver' => config('cache.default'),
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'error' => $e->getMessage(),
            ];
        }
    }
}