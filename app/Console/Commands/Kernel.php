<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Sync live matches every 5 minutes
        $schedule->command('sports:sync --sport=soccer --today')
                 ->everyFiveMinutes()
                 ->withoutOverlapping()
                 ->runInBackground();
        
        // Full sync once per day at 3 AM
        $schedule->command('sports:sync --sport=soccer --full')
                 ->dailyAt('3:00')
                 ->runInBackground();
        
        // Also sync basketball if you have it
        // $schedule->command('sports:sync --sport=basketball --today')->everyFiveMinutes();
    }
    

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}