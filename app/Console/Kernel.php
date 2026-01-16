<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        // Sync live scores every minute
        $schedule->command('sports:sync --sport=soccer')->everyMinute();
        $schedule->command('sports:sync --sport=nba')->everyMinute();
        $schedule->command('sports:sync --sport=nfl')->everyMinute();
        
        // Full sync once per day
        $schedule->command('sports:sync --full')->dailyAt('03:00');
        
        // Clear old cache
        $schedule->command('cache:clear')->weekly();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}