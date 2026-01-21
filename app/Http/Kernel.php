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
        // ================ LIVE SCORES SYNC ================
        // Sync live football scores every 30 seconds during match hours
        $schedule->command('sports:sync --sport=soccer --live --today')
            ->everyThirtySeconds()
            ->between('12:00', '23:59') // Match hours (UTC)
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

        // Sync live football scores every 2 minutes during non-peak hours
        $schedule->command('sports:sync --sport=soccer --live')
            ->everyTwoMinutes()
            ->between('00:00', '11:59')
            ->withoutOverlapping()
            ->runInBackground()
            ->name('offpeak-football-scores')
            ->description('Sync football scores during off-peak hours');

        // ================ DAILY UPDATES ================
        // Daily sync for today's football matches (morning update)
        $schedule->command('sports:sync --sport=soccer --today')
            ->dailyAt('06:00') // Early morning sync
            ->runInBackground()
            ->name('morning-football-sync')
            ->description('Morning sync for today\'s football matches');

        // Daily sync for upcoming football matches (afternoon update)
        $schedule->command('sports:sync --sport=soccer')
            ->dailyAt('14:00') // Afternoon sync
            ->runInBackground()
            ->name('afternoon-football-sync')
            ->description('Afternoon sync for upcoming football matches');

        // ================ FULL SYNC ================
        // Full sync with standings once per day (overnight)
        $schedule->command('sports:sync --sport=soccer --full')
            ->dailyAt('03:00') // Overnight when API usage is low
            ->runInBackground()
            ->name('full-football-sync')
            ->description('Full football data sync with standings');

        // ================ OTHER SPORTS ================
        // NBA sync (if you have NBA integration)
        if (config('services.nba.enabled', false)) {
            $schedule->command('sports:sync --sport=nba')
                ->hourly()
                ->between('18:00', '06:00') // During NBA game hours (EST)
                ->runInBackground()
                ->name('nba-sync')
                ->description('Sync NBA scores during game hours');
        }

        // NFL sync (if you have NFL integration)
        if (config('services.nfl.enabled', false)) {
            $schedule->command('sports:sync --sport=nfl')
                ->everyFiveMinutes()
                ->sundays()
                ->between('17:00', '23:59') // Sunday games
                ->runInBackground()
                ->name('nfl-sunday-sync')
                ->description('Sync NFL scores on Sundays');
            
            $schedule->command('sports:sync --sport=nfl')
                ->everyThirtyMinutes()
                ->mondays()
                ->between('00:00', '04:00') // Monday night games
                ->runInBackground()
                ->name('nfl-monday-sync')
                ->description('Sync NFL scores on Monday nights');
        }

        // ================ MAINTENANCE ================
        // Clear expired cache tags daily
        $schedule->command('cache:clear-expired')
            ->dailyAt('04:00')
            ->runInBackground()
            ->name('clear-expired-cache')
            ->description('Clear expired cache entries');

        // Clear application cache weekly
        $schedule->command('cache:clear')
            ->weekly()
            ->sundays()
            ->at('02:00')
            ->runInBackground()
            ->name('weekly-cache-clear')
            ->description('Weekly application cache clearance');

        // Clear view cache weekly
        $schedule->command('view:clear')
            ->weekly()
            ->sundays()
            ->at('02:30')
            ->runInBackground()
            ->name('weekly-view-clear')
            ->description('Weekly view cache clearance');

        // Clear route cache weekly
        $schedule->command('route:clear')
            ->weekly()
            ->sundays()
            ->at('02:45')
            ->runInBackground()
            ->name('weekly-route-clear')
            ->description('Weekly route cache clearance');

        // Clear config cache monthly
        $schedule->command('config:clear')
            ->monthly()
            ->runInBackground()
            ->name('monthly-config-clear')
            ->description('Monthly configuration cache clearance');

        // ================ MONITORING & LOGS ================
        // Monitor schedule health (runs every hour)
        $schedule->command('schedule:monitor')
            ->hourly()
            ->runInBackground()
            ->name('schedule-monitor')
            ->description('Monitor scheduled task health');

        // Prune old telescope entries (if using Laravel Telescope)
        if (class_exists('Laravel\Telescope\Telescope')) {
            $schedule->command('telescope:prune --hours=48')
                ->daily()
                ->runInBackground()
                ->name('prune-telescope')
                ->description('Prune old Telescope entries');
        }

        // Prune old failed jobs
        $schedule->command('queue:prune-failed --hours=72')
            ->daily()
            ->runInBackground()
            ->name('prune-failed-jobs')
            ->description('Prune old failed queue jobs');

        // ================ BACKUP ================
        // Database backup (if using spatie/laravel-backup)
        if (class_exists('Spatie\Backup\Tasks\Monitor\BackupDestinationStatus')) {
            $schedule->command('backup:clean')->daily()->at('01:00');
            $schedule->command('backup:run')->daily()->at('01:30');
        }

        // ================ NOTIFICATIONS ================
        // Send daily sync report (if you have a notifications system)
        if (class_exists('App\Console\Commands\NotifySyncReport')) {
            $schedule->command('notify:sync-report')
                ->dailyAt('07:00')
                ->weekdays()
                ->runInBackground()
                ->name('daily-sync-report')
                ->description('Send daily synchronization report');
        }

        // ================ DEBUG/LOG SCHEDULE ================
        // Log schedule run (for debugging - disable in production)
        if (config('app.debug', false)) {
            $schedule->call(function () {
                \Log::info('Scheduler ran at ' . now()->toDateTimeString());
            })->everyMinute()->name('debug-scheduler-log');
        }
    }

    /**
     * Register the commands for the application.
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }

    /**
     * Get the timezone that should be used by default for scheduled events.
     */
    protected function scheduleTimezone()
    {
        // Set to UTC for consistency with API times
        // You can change this to your local timezone if needed
        return 'UTC';
        
        // For Ethiopia time:
        // return 'Africa/Addis_Ababa';
        
        // For US Eastern time:
        // return 'America/New_York';
    }
}