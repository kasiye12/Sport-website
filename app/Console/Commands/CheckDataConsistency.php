<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;

class CheckDataConsistency extends Command
{
    protected $signature = 'sports:check-consistency';
    protected $description = 'Check data consistency across sports data';

    public function handle()
    {
        $this->info('Checking data consistency...');

        $issues = [];

        // Check for orphaned events
        $orphanedEvents = SportsEvent::whereDoesntHave('homeTeam')
            ->orWhereDoesntHave('awayTeam')
            ->orWhereDoesntHave('league')
            ->count();

        if ($orphanedEvents > 0) {
            $issues[] = "Found {$orphanedEvents} orphaned events";
        }

        // Check for teams without leagues
        $teamsWithoutLeagues = Team::whereNull('league_id')->count();
        if ($teamsWithoutLeagues > 0) {
            $issues[] = "Found {$teamsWithoutLeagues} teams without leagues";
        }

        // Check for duplicate external IDs
        $duplicates = $this->findDuplicateExternalIds();
        if (!empty($duplicates)) {
            $issues[] = "Found duplicate external IDs: " . implode(', ', $duplicates);
        }

        // Check for events with invalid dates
        $futureEvents = SportsEvent::where('event_date', '>', now()->addYear())
            ->count();
        if ($futureEvents > 0) {
            $issues[] = "Found {$futureEvents} events with dates more than 1 year in future";
        }

        // Check for events with impossible scores
        $impossibleScores = SportsEvent::where(function($query) {
                $query->where('home_team_score', '>', 200)
                      ->orWhere('away_team_score', '>', 200);
            })
            ->where('sport_type', '!=', 'basketball')
            ->count();

        if ($impossibleScores > 0) {
            $issues[] = "Found {$impossibleScores} events with impossible scores";
        }

        // Report issues
        if (empty($issues)) {
            $this->info('✅ Data consistency check passed!');
            return 0;
        }

        $this->error('❌ Found data consistency issues:');
        foreach ($issues as $issue) {
            $this->error("  - {$issue}");
        }

        // Log issues
        \Log::warning('Data consistency issues found', ['issues' => $issues]);

        // Attempt auto-fix
        if ($this->confirm('Attempt to fix issues automatically?')) {
            $this->call('sports:fix-consistency', ['--issues' => $issues]);
        }

        return 1;
    }

    private function findDuplicateExternalIds()
    {
        $tables = ['sports_events', 'teams', 'leagues', 'players'];
        $duplicates = [];

        foreach ($tables as $table) {
            $results = \DB::table($table)
                ->select('external_id', \DB::raw('COUNT(*) as count'))
                ->whereNotNull('external_id')
                ->groupBy('external_id')
                ->having('count', '>', 1)
                ->get();

            if ($results->isNotEmpty()) {
                $duplicates[$table] = $results->pluck('external_id')->toArray();
            }
        }

        return $duplicates;
    }
}