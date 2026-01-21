<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SportsEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

class SyncLiveMatches extends Command
{
    protected $signature = 'sports:live-update';
    protected $description = 'Update live matches with real-time data';

    public function handle(): int
    {
        $this->info('🔄 Updating live matches...');
        
        $apiKey = config('services.football_data.key') ?? env('FOOTBALL_DATA_API_KEY');
        $apiKey = trim($apiKey, '"\'');
        
        if (empty($apiKey)) {
            $this->error('API key not found');
            return Command::FAILURE;
        }
        
        // Get all live matches from database
        $liveMatches = SportsEvent::where('status', 'live')->get();
        
        if ($liveMatches->isEmpty()) {
            $this->info('No live matches found');
            return Command::SUCCESS;
        }
        
        $this->info("Found {$liveMatches->count()} live matches");
        
        foreach ($liveMatches as $match) {
            try {
                $this->updateSingleMatch($match, $apiKey);
                sleep(1); // Rate limiting
            } catch (\Exception $e) {
                $this->warn("Failed to update match {$match->id}: " . $e->getMessage());
            }
        }
        
        $this->info('✅ Live matches updated');
        return Command::SUCCESS;
    }
    
    protected function updateSingleMatch(SportsEvent $match, string $apiKey): void
    {
        $response = Http::withOptions(['verify' => false])
            ->withHeaders([
                'X-Auth-Token' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout(10)
            ->get("https://api.football-data.org/v4/matches/{$match->external_id}");
        
        if ($response->successful()) {
            $data = $response->json();
            
            // Update match details
            $match->update([
                'home_team_score' => $data['score']['fullTime']['home'] ?? $match->home_team_score,
                'away_team_score' => $data['score']['fullTime']['away'] ?? $match->away_team_score,
                'home_team_halftime_score' => $data['score']['halfTime']['home'] ?? $match->home_team_halftime_score,
                'away_team_halftime_score' => $data['score']['halfTime']['away'] ?? $match->away_team_halftime_score,
                'match_minute' => $data['minute'] ?? $match->match_minute,
                'match_clock' => $this->createLiveClockDisplay($data['minute'] ?? null, $data['status'] ?? ''),
                'status' => $this->mapMatchStatus($data['status'] ?? $match->status),
            ]);
            
            // Update events if match just finished
            if (($data['status'] ?? '') === 'FINISHED' && $match->status !== 'finished') {
                $this->info("Match {$match->id} finished!");
                // You could trigger additional actions here
            }
            
            $this->line("Updated match: {$match->homeTeam->short_name} {$match->home_team_score}-{$match->away_team_score} {$match->awayTeam->short_name} ({$match->match_clock})");
        }
    }
    
    protected function createLiveClockDisplay(?int $minute, string $status): string
    {
        if (!$minute) return '';
        
        $status = strtoupper($status);
        
        if ($status === 'PAUSED') {
            return "{$minute}' ⏸️";
        } elseif ($status === 'IN_PLAY') {
            return "{$minute}' ▶️";
        }
        
        return "{$minute}'";
    }
    
    protected function mapMatchStatus(string $status): string
    {
        $status = strtoupper(trim($status));
        
        return match ($status) {
            'LIVE', 'IN_PLAY', 'PAUSED' => 'live',
            'FINISHED', 'AWARDED' => 'finished',
            default => $status,
        };
    }
}