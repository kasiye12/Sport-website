<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FootballDataService;
use App\Models\League;
use App\Models\Team;
use App\Models\SportsEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SyncSportsData extends Command
{
    /**
     * Usage:
     * php artisan sports:sync --sport=soccer --today --full
     */
    protected $signature = 'sports:sync
        {--sport=all : all|soccer}
        {--full : Sync standings also}
        {--today : Sync only today (UTC-safe)}';

    protected $description = 'Sync sports data from Football-Data.org API';

    protected FootballDataService $footballData;

    public function __construct(FootballDataService $footballData)
    {
        parent::__construct();
        $this->footballData = $footballData;
    }

    public function handle(): int
    {
        $this->info('Starting sports data synchronization...');

        if (in_array($this->option('sport'), ['all', 'soccer'])) {
            $this->syncSoccerData(
                fullSync: (bool) $this->option('full'),
                todayOnly: (bool) $this->option('today')
            );
        }

        $this->info('Sports data synchronization completed!');
        return Command::SUCCESS;
    }

    /**
     * =======================
     * SOCCER SYNC (8 LEAGUES)
     * =======================
     */
    protected function syncSoccerData(bool $fullSync = false, bool $todayOnly = false): void
    {
        $this->info('Syncing soccer leagues...');

        try {
            $response = $this->footballData->getCompetitions();
            $competitions = $response['competitions'] ?? [];

            if (empty($competitions)) {
                throw new \Exception('No competitions returned from API');
            }

            // ✅ EXACTLY 8 LEAGUES
            $allowedCodes = [
                'PL',   // Premier League
                'CL',   // Champions League
                'PD',   // La Liga
                'SA',   // Serie A
                'BL1',  // Bundesliga
                'FL1',  // Ligue 1
                'DED',  // Eredivisie
                'WC',   // World Cup
            ];

            foreach ($competitions as $competition) {

                if (!in_array($competition['code'] ?? '', $allowedCodes)) {
                    continue;
                }

                /** =======================
                 * LEAGUE
                 * ======================= */
                $slug = Str::slug(
                    $competition['code'] . '-' .
                    ($competition['currentSeason']['startDate'] ?? 'season')
                );

                $league = League::updateOrCreate(
                    ['slug' => $slug],
                    [
                        'external_id' => $competition['id'],
                        'sport_type'  => 'soccer',
                        'name'        => $competition['name'],
                        'logo'        => $competition['emblem'] ?? null,
                        'country'     => $competition['area']['name'] ?? 'Unknown',
                        'is_active'   => true,
                    ]
                );

                $this->info("League: {$league->name}");

                /** =======================
                 * DATE RANGE (UTC SAFE)
                 * ======================= */
                if ($todayOnly) {
                    $dateFrom = Carbon::now('UTC')->subDays(1)->toDateString();
                    $dateTo   = Carbon::now('UTC')->addDays(3)->toDateString();
                } else {
                    $dateFrom = Carbon::now('UTC')->subDays(2)->toDateString();
                    $dateTo   = Carbon::now('UTC')->addDays(5)->toDateString();
                }

                $matchesResponse = $this->footballData->getMatches([
                    'competition' => $competition['id'],
                    'dateFrom'    => $dateFrom,
                    'dateTo'      => $dateTo,
                ]);

                $matches = $matchesResponse['matches'] ?? [];

                foreach ($matches as $match) {

                    if (
                        empty($match['homeTeam']['name']) ||
                        empty($match['awayTeam']['name'])
                    ) {
                        continue;
                    }

                    /** =======================
                     * TEAMS
                     * ======================= */
                    $homeTeam = $this->syncTeam($match['homeTeam'], $league->id);
                    $awayTeam = $this->syncTeam($match['awayTeam'], $league->id);

                    /** =======================
                     * EVENT
                     * ======================= */
                    SportsEvent::updateOrCreate(
                        ['external_id' => $match['id']],
                        [
                            'league_id'       => $league->id,
                            'home_team_id'    => $homeTeam->id,
                            'away_team_id'    => $awayTeam->id,
                            'event_date'      => Carbon::parse($match['utcDate'], 'UTC'),
                            'status'          => $this->mapMatchStatus($match['status']),
                            'home_team_score' => $match['score']['fullTime']['home'] ?? null,
                            'away_team_score' => $match['score']['fullTime']['away'] ?? null,
                            'statistics'      => json_encode($match['score']),
                        ]
                    );

                    $localTime = Carbon::parse($match['utcDate'], 'UTC')
                        ->setTimezone('Africa/Addis_Ababa')
                        ->format('h:i A');

                    $this->line(
                        "{$homeTeam->name} vs {$awayTeam->name} at {$localTime}"
                    );
                }

                if ($fullSync) {
                    $this->syncSoccerStandings($competition['id']);
                }
            }

        } catch (\Throwable $e) {
            $this->error('Soccer sync failed: ' . $e->getMessage());
            Log::error('Soccer sync error', ['exception' => $e]);
        }
    }

    /**
     * =======================
     * TEAM SYNC
     * =======================
     */
    protected function syncTeam(array $teamData, int $leagueId): Team
    {
        return Team::updateOrCreate(
            ['external_id' => $teamData['id']],
            [
                'league_id'  => $leagueId,
                'name'       => $teamData['name'],
                'short_name' => $teamData['shortName']
                    ?? Str::limit($teamData['name'], 3, ''),
                'logo'       => $teamData['crest'] ?? null,
                'city'       => $teamData['area']['name'] ?? 'Unknown',
            ]
        );
    }

    /**
     * =======================
     * STANDINGS
     * =======================
     */
    protected function syncSoccerStandings(int $competitionId): void
    {
        try {
            $this->footballData->getStandings($competitionId);
        } catch (\Throwable $e) {
            Log::warning('Standings sync skipped', [
                'competition' => $competitionId
            ]);
        }
    }

    /**
     * =======================
     * STATUS MAP
     * =======================
     */
    protected function mapMatchStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'LIVE', 'IN_PLAY', 'PAUSED' => 'live',
            'FINISHED' => 'finished',
            'POSTPONED', 'CANCELLED', 'SUSPENDED' => 'postponed',
            default => 'scheduled',
        };
    }
}
