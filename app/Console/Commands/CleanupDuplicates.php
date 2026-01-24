<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Team;
use App\Models\League;
use App\Models\SportsEvent;
use Illuminate\Support\Facades\DB;

class CleanupDuplicates extends Command
{
    protected $signature = 'cleanup:duplicates 
        {--tables=all : all|teams|leagues|events}
        {--dry-run : Show what would be deleted without actually deleting}
        {--force : Skip confirmation}
        {--disable-fk-checks : Temporarily disable foreign key checks}'; // NEW OPTION

    protected $description = 'Clean up duplicate teams, leagues, and events';

    public function handle()
    {
        $tables = $this->option('tables');
        $dryRun = $this->option('dry-run');
        $force = $this->option('force');
        $disableFkChecks = $this->option('disable-fk-checks'); // NEW

        // DISABLE FOREIGN KEY CHECKS IF REQUESTED
        if ($disableFkChecks && !$dryRun) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            $this->info('Foreign key checks disabled.');
        }

        $tablesToClean = $tables === 'all' ? ['teams', 'leagues', 'events'] : explode(',', $tables);

        foreach ($tablesToClean as $table) {
            $this->info("\n🔄 Processing {$table}...");
            
            switch ($table) {
                case 'teams':
                    $this->cleanupTeams($dryRun, $force);
                    break;
                case 'leagues':
                    $this->cleanupLeagues($dryRun, $force);
                    break;
                case 'events':
                    $this->cleanupEvents($dryRun, $force);
                    break;
                default:
                    $this->error("Unknown table: {$table}");
            }
        }

        // RE-ENABLE FOREIGN KEY CHECKS IF DISABLED
        if ($disableFkChecks && !$dryRun) {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            $this->info('Foreign key checks re-enabled.');
        }

        $this->info("\n✅ Cleanup completed!");
    }

    // ... rest of your methods remain the same ...

    private function cleanupTeams(bool $dryRun = false, bool $force = false)
    {
        // Method 1: By external_id (most reliable)
        $this->info("Looking for duplicate teams by external_id...");
        
        $duplicateExternalIds = DB::table('teams')
            ->select('external_id', DB::raw('COUNT(*) as count'))
            ->whereNotNull('external_id')
            ->groupBy('external_id')
            ->having('count', '>', 1)
            ->get();

        if ($duplicateExternalIds->isEmpty()) {
            $this->info("No duplicate teams found by external_id.");
        } else {
            $this->info("Found {$duplicateExternalIds->count()} teams with duplicate external_ids.");
            
            foreach ($duplicateExternalIds as $duplicate) {
                $teams = Team::where('external_id', $duplicate->external_id)
                    ->orderBy('created_at')
                    ->get();

                $this->info("External ID: {$duplicate->external_id}, Duplicates: {$duplicate->count}");
                
                // Keep the first one, delete the rest
                $teamsToKeep = $teams->first();
                $teamsToDelete = $teams->slice(1);
                
                foreach ($teamsToDelete as $team) {
                    $this->line("  Would delete team: {$team->name} (ID: {$team->id})");
                    
                    if (!$dryRun) {
                        if ($force || $this->confirm("Delete team '{$team->name}' (ID: {$team->id})?", true)) {
                            // Update events that reference this team
                            DB::table('sports_events')
                                ->where('home_team_id', $team->id)
                                ->update(['home_team_id' => $teamsToKeep->id]);
                            
                            DB::table('sports_events')
                                ->where('away_team_id', $team->id)
                                ->update(['away_team_id' => $teamsToKeep->id]);
                            
                            $team->delete();
                            $this->line("  ✅ Deleted team: {$team->name}");
                        }
                    }
                }
            }
        }

        // Method 2: By name and league (if similar names in same league)
        $this->info("\nLooking for duplicate teams by name and league...");
        
        $duplicateNames = DB::table('teams as t1')
            ->select('t1.name', 't1.league_id', DB::raw('COUNT(*) as count'))
            ->join('teams as t2', function($join) {
                $join->on('t1.name', '=', 't2.name')
                     ->on('t1.league_id', '=', 't2.league_id')
                     ->on('t1.id', '<', 't2.id');
            })
            ->groupBy('t1.name', 't1.league_id')
            ->having('count', '>', 0)
            ->get();

        if ($duplicateNames->isEmpty()) {
            $this->info("No duplicate teams found by name and league.");
        } else {
            $this->info("Found {$duplicateNames->count()} teams with duplicate names in same league.");
            
            foreach ($duplicateNames as $duplicate) {
                $teams = Team::where('name', $duplicate->name)
                    ->where('league_id', $duplicate->league_id)
                    ->orderBy('created_at')
                    ->get();

                $this->info("Name: {$duplicate->name}, League ID: {$duplicate->league_id}, Duplicates: " . $teams->count());
                
                // Keep the one with the most data (logo, stadium, etc.)
                $teamsToKeep = $teams->sortByDesc(function($team) {
                    $score = 0;
                    if ($team->logo) $score += 10;
                    if ($team->external_id) $score += 5;
                    if ($team->stadium && $team->stadium != 'Unknown Stadium') $score += 3;
                    if ($team->city && $team->city != 'Unknown City') $score += 2;
                    return $score;
                })->first();
                
                $teamsToDelete = $teams->where('id', '!=', $teamsToKeep->id);
                
                foreach ($teamsToDelete as $team) {
                    $this->line("  Would delete team: {$team->name} (ID: {$team->id})");
                    
                    if (!$dryRun) {
                        if ($force || $this->confirm("Delete team '{$team->name}' (ID: {$team->id})?", true)) {
                            // Update events that reference this team
                            DB::table('sports_events')
                                ->where('home_team_id', $team->id)
                                ->update(['home_team_id' => $teamsToKeep->id]);
                            
                            DB::table('sports_events')
                                ->where('away_team_id', $team->id)
                                ->update(['away_team_id' => $teamsToKeep->id]);
                            
                            $team->delete();
                            $this->line("  ✅ Deleted team: {$team->name}");
                        }
                    }
                }
            }
        }
    }

    private function cleanupLeagues(bool $dryRun = false, bool $force = false)
    {
        // Method 1: By external_id
        $this->info("Looking for duplicate leagues by external_id...");
        
        $duplicateExternalIds = DB::table('leagues')
            ->select('external_id', DB::raw('COUNT(*) as count'))
            ->whereNotNull('external_id')
            ->groupBy('external_id')
            ->having('count', '>', 1)
            ->get();

        if ($duplicateExternalIds->isEmpty()) {
            $this->info("No duplicate leagues found by external_id.");
        } else {
            $this->info("Found {$duplicateExternalIds->count()} leagues with duplicate external_ids.");
            
            foreach ($duplicateExternalIds as $duplicate) {
                $leagues = League::where('external_id', $duplicate->external_id)
                    ->orderBy('created_at')
                    ->get();

                $this->info("External ID: {$duplicate->external_id}, Duplicates: {$duplicate->count}");
                
                // Keep the first one, delete the rest
                $leagueToKeep = $leagues->first();
                $leaguesToDelete = $leagues->slice(1);
                
                foreach ($leaguesToDelete as $league) {
                    $this->line("  Would delete league: {$league->name} (ID: {$league->id})");
                    
                    if (!$dryRun) {
                        if ($force || $this->confirm("Delete league '{$league->name}' (ID: {$league->id})?", true)) {
                            // Update teams that reference this league
                            DB::table('teams')
                                ->where('league_id', $league->id)
                                ->update(['league_id' => $leagueToKeep->id]);
                            
                            // Update events that reference this league
                            DB::table('sports_events')
                                ->where('league_id', $league->id)
                                ->update(['league_id' => $leagueToKeep->id]);
                            
                            $league->delete();
                            $this->line("  ✅ Deleted league: {$league->name}");
                        }
                    }
                }
            }
        }

        // Method 2: By name
        $this->info("\nLooking for duplicate leagues by name...");
        
        $duplicateNames = DB::table('leagues')
            ->select('name', DB::raw('COUNT(*) as count'))
            ->groupBy('name')
            ->having('count', '>', 1)
            ->get();

        if ($duplicateNames->isEmpty()) {
            $this->info("No duplicate leagues found by name.");
        } else {
            $this->info("Found {$duplicateNames->count()} leagues with duplicate names.");
            
            foreach ($duplicateNames as $duplicate) {
                $leagues = League::where('name', $duplicate->name)
                    ->orderBy('created_at')
                    ->get();

                $this->info("Name: {$duplicate->name}, Duplicates: {$duplicate->count}");
                
                // Keep the one with the most data
                $leagueToKeep = $leagues->sortByDesc(function($league) {
                    $score = 0;
                    if ($league->logo) $score += 10;
                    if ($league->external_id) $score += 5;
                    if ($league->country && $league->country != 'Unknown') $score += 3;
                    return $score;
                })->first();
                
                $leaguesToDelete = $leagues->where('id', '!=', $leagueToKeep->id);
                
                foreach ($leaguesToDelete as $league) {
                    $this->line("  Would delete league: {$league->name} (ID: {$league->id})");
                    
                    if (!$dryRun) {
                        if ($force || $this->confirm("Delete league '{$league->name}' (ID: {$league->id})?", true)) {
                            // Update teams that reference this league
                            DB::table('teams')
                                ->where('league_id', $league->id)
                                ->update(['league_id' => $leagueToKeep->id]);
                            
                            // Update events that reference this league
                            DB::table('sports_events')
                                ->where('league_id', $league->id)
                                ->update(['league_id' => $leagueToKeep->id]);
                            
                            $league->delete();
                            $this->line("  ✅ Deleted league: {$league->name}");
                        }
                    }
                }
            }
        }
    }

    private function cleanupEvents(bool $dryRun = false, bool $force = false)
    {
        // Method 1: By external_id
        $this->info("Looking for duplicate events by external_id...");
        
        $duplicateExternalIds = DB::table('sports_events')
            ->select('external_id', DB::raw('COUNT(*) as count'))
            ->whereNotNull('external_id')
            ->groupBy('external_id')
            ->having('count', '>', 1)
            ->get();

        if ($duplicateExternalIds->isEmpty()) {
            $this->info("No duplicate events found by external_id.");
        } else {
            $this->info("Found {$duplicateExternalIds->count()} events with duplicate external_ids.");
            
            foreach ($duplicateExternalIds as $duplicate) {
                $events = SportsEvent::where('external_id', $duplicate->external_id)
                    ->orderBy('created_at')
                    ->get();

                $this->info("External ID: {$duplicate->external_id}, Duplicates: {$duplicate->count}");
                
                // Keep the one with the most data (scores, status, etc.)
                $eventToKeep = $events->sortByDesc(function($event) {
                    $score = 0;
                    if ($event->status == 'finished') $score += 20;
                    if ($event->status == 'live') $score += 15;
                    if ($event->home_team_score !== null) $score += 10;
                    if ($event->away_team_score !== null) $score += 10;
                    if ($event->statistics) $score += 5;
                    if ($event->match_minute) $score += 3;
                    return $score;
                })->first();
                
                $eventsToDelete = $events->where('id', '!=', $eventToKeep->id);
                
                foreach ($eventsToDelete as $event) {
                    $homeTeam = $event->homeTeam->name ?? 'Unknown';
                    $awayTeam = $event->awayTeam->name ?? 'Unknown';
                    $this->line("  Would delete event: {$homeTeam} vs {$awayTeam} on {$event->event_date} (ID: {$event->id})");
                    
                    if (!$dryRun) {
                        if ($force || $this->confirm("Delete this event (ID: {$event->id})?", true)) {
                            // Delete associated comments
                            DB::table('comments')
                                ->where('commentable_type', 'App\Models\SportsEvent')
                                ->where('commentable_id', $event->id)
                                ->delete();
                            
                            $event->delete();
                            $this->line("  ✅ Deleted event ID: {$event->id}");
                        }
                    }
                }
            }
        }

        // Method 2: Same teams on same date
        $this->info("\nLooking for duplicate events by same teams and date...");
        
        $duplicateMatches = DB::table('sports_events')
            ->select(
                'home_team_id', 
                'away_team_id', 
                DB::raw('DATE(event_date) as event_date'),
                DB::raw('COUNT(*) as count')
            )
            ->groupBy('home_team_id', 'away_team_id', DB::raw('DATE(event_date)'))
            ->having('count', '>', 1)
            ->get();

        if ($duplicateMatches->isEmpty()) {
            $this->info("No duplicate events found by same teams and date.");
        } else {
            $this->info("Found {$duplicateMatches->count()} duplicate events by same teams and date.");
            
            foreach ($duplicateMatches as $duplicate) {
                $events = SportsEvent::where('home_team_id', $duplicate->home_team_id)
                    ->where('away_team_id', $duplicate->away_team_id)
                    ->whereDate('event_date', $duplicate->event_date)
                    ->orderBy('created_at')
                    ->get();

                $homeTeamName = $events->first()->homeTeam->name ?? 'Team ' . $duplicate->home_team_id;
                $awayTeamName = $events->first()->awayTeam->name ?? 'Team ' . $duplicate->away_team_id;
                
                $this->info("Match: {$homeTeamName} vs {$awayTeamName} on {$duplicate->event_date}, Duplicates: {$duplicate->count}");
                
                // Keep the one with the most data
                $eventToKeep = $events->sortByDesc(function($event) {
                    $score = 0;
                    if ($event->status == 'finished') $score += 20;
                    if ($event->status == 'live') $score += 15;
                    if ($event->home_team_score !== null) $score += 10;
                    if ($event->away_team_score !== null) $score += 10;
                    if ($event->statistics) $score += 5;
                    if ($event->match_minute) $score += 3;
                    if ($event->venue && $event->venue != 'Unknown') $score += 2;
                    return $score;
                })->first();
                
                $eventsToDelete = $events->where('id', '!=', $eventToKeep->id);
                
                foreach ($eventsToDelete as $event) {
                    $this->line("  Would delete event ID: {$event->id}");
                    
                    if (!$dryRun) {
                        if ($force || $this->confirm("Delete event ID: {$event->id}?", true)) {
                            // Delete associated comments
                            DB::table('comments')
                                ->where('commentable_type', 'App\Models\SportsEvent')
                                ->where('commentable_id', $event->id)
                                ->delete();
                            
                            $event->delete();
                            $this->line("  ✅ Deleted event ID: {$event->id}");
                        }
                    }
                }
            }
        }
    }
}