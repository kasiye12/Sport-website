<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Helpers\RateLimiter;

class CheckRateLimit extends Command
{
    protected $signature = 'rate:check
        {--clear : Clear all rate limits}
        {--key= : Check specific key}';
    
    protected $description = 'Check current rate limit status';
    
    public function handle(): int
    {
        if ($this->option('clear')) {
            if ($this->option('key')) {
                RateLimiter::clear($this->option('key'));
                $this->info("✅ Rate limit cleared for: " . $this->option('key'));
            } else {
                // Clear all
                $keys = ['football_data_api', 'live_sync', 'match_sync', 'standings_sync'];
                foreach ($keys as $key) {
                    RateLimiter::clear($key);
                }
                $this->info("✅ All rate limits cleared!");
            }
            return Command::SUCCESS;
        }
        
        if ($this->option('key')) {
            $status = RateLimiter::getStatus($this->option('key'));
            $this->displayStatus([$this->option('key') => $status]);
        } else {
            $statuses = RateLimiter::getAllStatuses();
            $this->displayStatus($statuses);
        }
        
        return Command::SUCCESS;
    }
    
    protected function displayStatus(array $statuses): void
    {
        $headers = ['Key', 'Current', 'Max', 'Remaining', 'Usage %', 'Reset In'];
        $rows = [];
        
        foreach ($statuses as $key => $status) {
            $percentage = round($status['percentage'], 1);
            $resetIn = round($status['reset_in'], 1) . 's';
            
            // Color code based on usage
            $current = $status['current'];
            if ($percentage >= 90) {
                $current = "<fg=red>{$current}</>";
            } elseif ($percentage >= 70) {
                $current = "<fg=yellow>{$current}</>";
            }
            
            $rows[] = [
                $key,
                $current,
                $status['max'],
                $status['remaining'],
                $percentage . '%',
                $resetIn,
            ];
        }
        
        $this->table($headers, $rows);
        
        // Show warning if any rate limits are high
        foreach ($statuses as $key => $status) {
            if ($status['percentage'] >= 80) {
                $this->warn("⚠️  Rate limit for '{$key}' is at {$status['percentage']}%!");
            }
        }
    }
}