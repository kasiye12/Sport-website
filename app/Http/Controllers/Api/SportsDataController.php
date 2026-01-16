<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Api\FootballDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FootballDataController extends Controller
{
    protected $footballData;

    public function __construct(FootballDataService $footballData)
    {
        $this->footballData = $footballData;
    }

    /**
     * @OA\Get(
     *     path="/api/football/competitions",
     *     summary="Get all available competitions",
     *     tags={"Football"},
     *     @OA\Response(
     *         response=200,
     *         description="List of competitions"
     *     )
     * )
     */
    public function getCompetitions()
    {
        try {
            $competitions = $this->footballData->getCompetitions();
            
            return response()->json([
                'success' => true,
                'count' => count($competitions),
                'competitions' => $competitions,
                'cached' => Cache::has('football_competitions'),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch competitions',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/competitions/{code}",
     *     summary="Get specific competition",
     *     tags={"Football"},
     *     @OA\Parameter(
     *         name="code",
     *         in="path",
     *         required=true,
     *         description="Competition code (e.g., PL, CL, WC)"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Competition details"
     *     )
     * )
     */
    public function getCompetition($code)
    {
        try {
            $competition = $this->footballData->getCompetition($code);
            
            if (!$competition) {
                return response()->json([
                    'success' => false,
                    'message' => 'Competition not found',
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'competition' => $competition,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch competition',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/matches",
     *     summary="Get matches",
     *     tags={"Football"},
     *     @OA\Parameter(
     *         name="competition",
     *         in="query",
     *         required=false,
     *         description="Filter by competition code"
     *     ),
     *     @OA\Parameter(
     *         name="dateFrom",
     *         in="query",
     *         required=false,
     *         description="Start date (YYYY-MM-DD)"
     *     ),
     *     @OA\Parameter(
     *         name="dateTo",
     *         in="query",
     *         required=false,
     *         description="End date (YYYY-MM-DD)"
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         required=false,
     *         description="Match status (SCHEDULED, LIVE, FINISHED)"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of matches"
     *     )
     * )
     */
    public function getMatches(Request $request)
    {
        try {
            $params = $request->only(['competition', 'dateFrom', 'dateTo', 'status', 'matchday']);
            
            $matches = $this->footballData->getMatches($params);
            
            return response()->json([
                'success' => true,
                'count' => count($matches),
                'filters' => $params,
                'matches' => $matches,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch matches',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/standings/{code}",
     *     summary="Get competition standings",
     *     tags={"Football"},
     *     @OA\Parameter(
     *         name="code",
     *         in="path",
     *         required=true,
     *         description="Competition code"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Competition standings"
     *     )
     * )
     */
    public function getStandings($code)
    {
        try {
            $standings = $this->footballData->getStandings($code);
            
            if (!$standings) {
                return response()->json([
                    'success' => false,
                    'message' => 'Standings not found',
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'competition' => $standings['competition'] ?? null,
                'season' => $standings['season'] ?? null,
                'standings' => $standings['standings'] ?? [],
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch standings',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/team/{id}",
     *     summary="Get team details",
     *     tags={"Football"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Team ID"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Team details"
     *     )
     * )
     */
    public function getTeam($id)
    {
        try {
            $team = $this->footballData->getTeam($id);
            
            if (!$team) {
                return response()->json([
                    'success' => false,
                    'message' => 'Team not found',
                ], 404);
            }
            
            return response()->json([
                'success' => true,
                'team' => $team,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch team',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/live",
     *     summary="Get live matches",
     *     tags={"Football"},
     *     @OA\Response(
     *         response=200,
     *         description="Live matches"
     *     )
     * )
     */
    public function getLiveMatches()
    {
        try {
            $matches = $this->footballData->getMatches(['status' => 'LIVE']);
            
            return response()->json([
                'success' => true,
                'count' => count($matches),
                'matches' => $matches,
                'timestamp' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch live matches',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/today",
     *     summary="Get today's matches",
     *     tags={"Football"},
     *     @OA\Response(
     *         response=200,
     *         description="Today's matches"
     *     )
     * )
     */
    public function getTodayMatches()
    {
        try {
            $today = date('Y-m-d');
            $matches = $this->footballData->getMatches([
                'dateFrom' => $today,
                'dateTo' => $today,
            ]);
            
            return response()->json([
                'success' => true,
                'date' => $today,
                'count' => count($matches),
                'matches' => $matches,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch today\'s matches',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/scorers/{code}",
     *     summary="Get top scorers for competition",
     *     tags={"Football"},
     *     @OA\Parameter(
     *         name="code",
     *         in="path",
     *         required=true,
     *         description="Competition code"
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         required=false,
     *         description="Number of scorers (default: 20)"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Top scorers"
     *     )
     * )
     */
    public function getScorers($code, Request $request)
    {
        try {
            $limit = $request->get('limit', 20);
            $scorers = $this->footballData->getScorers($code, $limit);
            
            return response()->json([
                'success' => true,
                'count' => count($scorers),
                'scorers' => $scorers,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch scorers',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/status",
     *     summary="Get API status",
     *     tags={"Football"},
     *     @OA\Response(
     *         response=200,
     *         description="API status and rate limits"
     *     )
     * )
     */
    public function getApiStatus()
    {
        try {
            $status = $this->footballData->getApiStatus();
            
            return response()->json([
                'success' => true,
                'status' => $status,
                'timestamp' => now()->toDateTimeString(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch API status',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/football/team/{id}/matches",
     *     summary="Get team matches",
     *     tags={"Football"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Team ID"
     *     ),
     *     @OA\Parameter(
     *         name="limit",
     *         in="query",
     *         required=false,
     *         description="Number of matches"
     *     ),
     *     @OA\Parameter(
     *         name="status",
     *         in="query",
     *         required=false,
     *         description="Match status"
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Team matches"
     *     )
     * )
     */
    public function getTeamMatches($id, Request $request)
    {
        try {
            $params = $request->only(['limit', 'status', 'dateFrom', 'dateTo']);
            
            if ($request->has('limit')) {
                $params['limit'] = (int) $params['limit'];
            }
            
            $matches = $this->footballData->getTeamMatches($id, $params);
            
            return response()->json([
                'success' => true,
                'count' => count($matches),
                'team_id' => $id,
                'matches' => $matches,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch team matches',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}