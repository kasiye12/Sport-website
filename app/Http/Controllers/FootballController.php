<?php

namespace App\Http\Controllers;

use App\Services\Api\FootballDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class FootballController extends Controller
{
    protected $footballData;

    public function __construct(FootballDataService $footballData)
    {
        $this->footballData = $footballData;
    }

    /**
     * Home page: live matches, today matches, competitions
     */
    public function index()
    {
        try {
            $competitions = Cache::remember('football_competitions', 3600, function () {
                return $this->footballData->getCompetitions(); // Returns array of competitions only
            });

            $liveMatches = $this->footballData->getLiveMatches();
            $todayMatches = $this->footballData->getTodayMatches();

            $majorCompetitions = collect($competitions)->filter(function ($comp) {
                return in_array($comp['code'] ?? null, ['PL','CL','PD','SA','BL1','FL1','WC','EC']);
            });

            return view('football.index', compact(
                'liveMatches',
                'todayMatches',
                'competitions',
                'majorCompetitions'
            ));

        } catch (\Exception $e) {
            Log::error('Football index error: ' . $e->getMessage());

            return view('football.index', [
                'liveMatches' => [],
                'todayMatches' => [],
                'competitions' => [],
                'majorCompetitions' => collect(),
                'error' => 'Unable to load football data',
            ]);
        }
    }

    /**
     * Competition details
     */
    public function competition($id)
    {
        try {
            $competition = $this->footballData->getCompetition($id);

            if (!$competition) {
                abort(404, 'Competition not found');
            }

            $standings = $this->footballData->getStandings($id);

            // Safe match range ±3 days
            $matches = $this->footballData->getMatches([
                'competition' => $id,
                'dateFrom' => Carbon::now()->subDays(3)->toDateString(),
                'dateTo' => Carbon::now()->addDays(3)->toDateString(),
            ]);

            $scorers = $this->footballData->getScorers($id, 10);
            $currentMatchday = $competition['currentSeason']['currentMatchday'] ?? null;

            return view('football.competition', compact(
                'competition',
                'standings',
                'matches',
                'scorers',
                'currentMatchday'
            ));

        } catch (\Exception $e) {
            Log::error("Competition error ({$id}): " . $e->getMessage());
            abort(404, 'Unable to load competition data');
        }
    }

    /**
     * Matches list / filter page
     */
    public function matches(Request $request)
    {
        try {
            $params = array_filter($request->only(['competition', 'dateFrom', 'dateTo', 'status']));

            if ($request->filled('date')) {
                $params['dateFrom'] = $request->date;
                $params['dateTo'] = $request->date;
            }

            if (!isset($params['dateFrom'], $params['dateTo'])) {
                $params['dateFrom'] = Carbon::now()->subDays(1)->toDateString();
                $params['dateTo'] = Carbon::now()->addDays(1)->toDateString();
            }

            $matches = $this->footballData->getMatches($params);

            $competitions = Cache::remember('football_competitions', 3600, function () {
                return $this->footballData->getCompetitions();
            });

            return view('football.matches', compact('matches', 'competitions', 'params'));

        } catch (\Exception $e) {
            Log::error('Matches error: ' . $e->getMessage());

            return view('football.matches', [
                'matches' => [],
                'competitions' => [],
                'params' => [],
                'error' => 'Unable to load matches',
            ]);
        }
    }

    /**
     * Live matches page
     */
    public function live()
    {
        try {
            $matches = $this->footballData->getLiveMatches();

            return view('football.live', [
                'matches' => $matches,
                'count' => count($matches),
                'timestamp' => now()->toDateTimeString(),
            ]);

        } catch (\Exception $e) {
            Log::error('Live matches error: ' . $e->getMessage());

            return view('football.live', [
                'matches' => [],
                'count' => 0,
                'error' => 'Unable to load live matches',
            ]);
        }
    }

    /**
     * Team page
     */
    public function team($id)
    {
        try {
            $team = $this->footballData->getTeam($id);

            if (!$team) {
                abort(404, 'Team not found');
            }

            $matches = $this->footballData->getTeamMatches($id, ['limit' => 10]);

            return view('football.team', compact('team', 'matches'));

        } catch (\Exception $e) {
            Log::error("Team error ({$id}): " . $e->getMessage());
            abort(404, 'Unable to load team data');
        }
    }

    /**
     * Standings page
     */
    public function standings($id)
    {
        try {
            $competition = $this->footballData->getCompetition($id);
            $standings = $this->footballData->getStandings($id);

            if (!$competition || !$standings) {
                abort(404, 'Standings not found');
            }

            return view('football.standings', compact('standings', 'competition'));

        } catch (\Exception $e) {
            Log::error("Standings error ({$id}): " . $e->getMessage());
            abort(404, 'Unable to load standings');
        }
    }

    /**
     * Top scorers page
     */
    public function scorers($id)
    {
        try {
            $competition = $this->footballData->getCompetition($id);
            $scorers = $this->footballData->getScorers($id);

            return view('football.scorers', compact('scorers', 'competition'));

        } catch (\Exception $e) {
            Log::error("Scorers error ({$id}): " . $e->getMessage());

            return view('football.scorers', [
                'scorers' => [],
                'competition' => null,
                'error' => 'Unable to load scorers',
            ]);
        }
    }

    /**
     * API status page
     */
    public function apiStatus()
    {
        try {
            $status = $this->footballData->getApiStatus();

            return view('football.status', compact('status'));

        } catch (\Exception $e) {
            Log::error('API status error: ' . $e->getMessage());

            return view('football.status', [
                'status' => null,
                'error' => 'Unable to fetch API status',
            ]);
        }
    }
}
