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
        // ================ RATE LIMIT AWARE SCHEDULING ================
        // Free tier allows ~10 requests per minute, so we need to be careful
        
        // ================ PREMIER LEAGUE (HIGH PRIORITY) ================
        $schedule->command('sports:sync --sport=soccer --leagues=PL --live --debug --retry=2')
            ->everyMinute()
            ->between('12:00', '23:59')
            ->withoutOverlapping()
            ->runInBackground()
            ->name('live-premier-league')
            ->description('Sync live Premier League matches')
            ->before(function () {
                $this->logSyncStart('Premier League Live');
                Cache::increment('sync_count_pl');
            })
            ->onSuccess(function () {
                \Log::info('Premier League live sync successful');
            })
            ->onFailure(function () {
                \Log::error('Premier League live sync failed');
                // Auto-disable for 5 minutes on failure
                Cache::put('pl_sync_disabled', true, 300);
            })
            ->skip(function () {
                // Skip if we've hit rate limits
                return Cache::get('api_rate_limit_exceeded', false) || 
                       Cache::get('pl_sync_disabled', false);
            });

        // ================ CHAMPIONS LEAGUE ================
        $schedule->command('sports:sync --sport=soccer --leagues=CL --live --debug --retry=2')
            ->everyTwoMinutes()
            ->between('18:00', '23:59')
            ->tuesdays()
            ->wednesdays()
            ->withoutOverlapping()
            ->runInBackground()
            ->name('live-champions-league')
            ->description('Sync live Champions League matches');

        // ================ ROTATING LEAGUE SYNC (Every 5 minutes) ================
        $schedule->command('sports:sync --sport=soccer --leagues=BL1 --live --today')
            ->everyFiveMinutes()
            ->between('14:00', '23:59')
            ->name('bundesliga-sync')
            ->description('Sync Bundesliga matches')
            ->runInBackground();

        $schedule->command('sports:sync --sport=soccer --leagues=SA --live --today')
            ->everyFiveMinutes()
            ->between('14:00', '23:59')
            ->skip(function () {
                // Skip if we synced BL1 recently
                return time() % 600 < 300;
            })
            ->name('serie-a-sync')
            ->description('Sync Serie A matches')
            ->runInBackground();

        $schedule->command('sports:sync --sport=soccer --leagues=FL1 --live --today')
            ->everyFiveMinutes()
            ->between('14:00', '23:59')
            ->skip(function () {
                // Skip if we synced SA recently
                return time() % 600 < 150 || time() % 600 > 450;
            })
            ->name('ligue-1-sync')
            ->description('Sync Ligue 1 matches')
            ->runInBackground();

        // ================ TODAY'S MATCHES SYNC ================
        // Update all today's matches (no live flag) every 10 minutes
        $schedule->command('sports:sync --sport=soccer --today --clean-duplicates --no-wait')
            ->everyTenMinutes()
            ->between('06:00', '23:59')
            ->withoutOverlapping()
            ->runInBackground()
            ->name('today-matches-sync')
            ->description('Sync all today\'s matches')
            ->after(function () {
                // Update cache after sync
                Cache::put('last_today_sync', now(), 600);
            });

        // ================ LIVE MATCHES DAEMON ================
        // Run a continuous live sync daemon during peak hours
        $schedule->command('sports:daemon --interval=45 --competitions=PL,CL,BL1,SA,FL1,PD --max-runtime=14400')
            ->dailyAt('12:00')
            ->runInBackground()
            ->withoutOverlapping()
            ->name('live-sync-daemon')
            ->description('Run continuous live sync daemon (4 hours)')
            ->after(function () {
                Cache::forget('live_daemon_running');
            });

        // ================ UPCOMING MATCHES SYNC ================
        // Sync upcoming matches twice daily
        $schedule->command('sports:sync --sport=soccer --leagues=PL,CL,BL1,SA,FL1,PD')
            ->twiceDaily(8, 16)
            ->runInBackground()
            ->name('upcoming-matches-sync')
            ->description('Sync upcoming matches');

        // ================ FULL SYNC WITH STANDINGS ================
        // Full sync with standings once per day during off-peak
        $schedule->command('sports:sync --sport=soccer --full --clean-duplicates')
            ->dailyAt('04:00')
            ->runInBackground()
            ->name('full-football-sync')
            ->description('Full sync with standings');

        // ================ UEFA COMPETITIONS ================
        // Champions League specific (accessible)
        $schedule->command('sports:sync --uefa')
            ->dailyAt('17:00')
            ->tuesdays()
            ->wednesdays()
            ->runInBackground()
            ->name('uefa-sync')
            ->description('Sync UEFA competitions');

        // ================ MAINTENANCE & CLEANUP ================
        // Clean up duplicates weekly
        $schedule->command('cleanup:duplicates --tables=events,teams,leagues --force')
            ->weekly()
            ->sundays()
            ->at('03:00')
            ->runInBackground()
            ->name('weekly-cleanup')
            ->description('Weekly duplicate cleanup');

        // Clear sync locks and error counts hourly
        $schedule->call(function () {
            Cache::forget('api_rate_limit_exceeded');
            Cache::forget('api_error_count');
            Cache::forget('pl_sync_disabled');
            Cache::forget('sa_sync_disabled');
            Cache::forget('bl1_sync_disabled');
        })->hourly()->name('clear-sync-locks');

        // ================ API HEALTH CHECK ================
        // Check API health every 30 minutes
        $schedule->command('sports:sync --debug --sport=soccer --leagues=PL')
            ->everyThirtyMinutes()
            ->name('api-health-check')
            ->description('Check API health')
            ->runInBackground()
            ->before(function () {
                \Log::info('API health check started');
            });

        // ================ CACHE MANAGEMENT ================
        $schedule->command('cache:clear-expired')->dailyAt('03:30');
        $schedule->command('view:clear')->weekly()->sundays()->at('02:30');
        $schedule->command('route:clear')->weekly()->sundays()->at('02:45');
        
        // ================ MONITORING ================
        if (class_exists('Laravel\Telescope\Telescope')) {
            $schedule->command('telescope:prune')->daily();
        }

        $schedule->command('queue:prune-failed --hours=72')->daily();

        // ================ DEBUG LOGGING ================
        if (config('app.debug')) {
            $schedule->call(function () {
                $syncStats = [
                    'last_pl_sync' => Cache::get('last_pl_sync'),
                    'last_cl_sync' => Cache::get('last_cl_sync'),
                    'api_error_count' => Cache::get('api_error_count', 0),
                    'rate_limit_exceeded' => Cache::get('api_rate_limit_exceeded', false),
                    'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2)
                ];
                \Log::info('Scheduler Debug', $syncStats);
            })->everyFiveMinutes();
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
        // Use UTC for API consistency
        return 'UTC';
    }

    /**
     * Helper method to log sync start
     */
    private function logSyncStart(string $syncType): void
    {
        \Log::info("Starting {$syncType} sync", [
            'time' => now()->toDateTimeString(),
            'memory' => round(memory_get_usage(true) / 1024 / 1024, 2) . 'MB'
        ]);
    }
}