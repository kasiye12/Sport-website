<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule)
    {
        // Live scores sync every 30 seconds during match hours (12:00-23:59 UTC)
        $schedule->command('sports:sync --sport=soccer --live --today')
            ->everyThirtySeconds()
            ->between('12:00', '23:59')
            ->withoutOverlapping()
            ->runInBackground()
            ->name('live-football-scores')
            ->description('Sync live football scores every 30 seconds')
            ->before(function () {
                \Log::info('Starting live football scores sync');
            })
            ->onSuccess(function () {
                \Log::info('Live football scores sync completed');
            })
            ->onFailure(function () {
                \Log::error('Live football scores sync failed');
            });

        // Daily morning sync (6:00 AM)
        $schedule->command('sports:sync --sport=soccer --today')
            ->dailyAt('06:00')
            ->runInBackground()
            ->name('morning-soccer-sync')
            ->description('Morning sync for today\'s soccer matches');

        // Full overnight sync (3:00 AM)
        $schedule->command('sports:sync --sport=soccer --full')
            ->dailyAt('03:00')
            ->runInBackground()
            ->name('full-soccer-sync')
            ->description('Full soccer data sync with standings');

        // Weekly cache clearing
        $schedule->command('cache:clear')->weekly()->sundays()->at('02:00');
    }

    /**
     * Register the commands for the application.
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');
        require base_path('routes/console.php');
    }
}