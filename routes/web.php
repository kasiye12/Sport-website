<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SportsEventController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\EventController; // ADD THIS LINE
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Api\SportsEventController as ApiSportsEventController;
use App\Http\Controllers\Api\FootballDataController;
use App\Http\Controllers\FootballController;
use App\Http\Controllers\Api\LiveScoreController;
use App\Http\Controllers\LiveScoreController as WebLiveScoreController;

// Authentication routes
require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

// ================ FOOTBALL ROUTES ================
Route::prefix('football')->group(function () {
    Route::get('/', [FootballController::class, 'index'])->name('football.index');
    Route::get('/live', [FootballController::class, 'live'])->name('football.live');
    Route::get('/matches', [FootballController::class, 'matches'])->name('football.matches');
    Route::get('/competition/{code}', [FootballController::class, 'competition'])->name('football.competition');
    Route::get('/standings/{code}', [FootballController::class, 'standings'])->name('football.standings');
    Route::get('/scorers/{code}', [FootballController::class, 'scorers'])->name('football.scorers');
    Route::get('/team/{id}', [FootballController::class, 'team'])->name('football.team');
    Route::get('/match/{id}', [FootballController::class, 'match'])->name('football.match');
    Route::get('/status', [FootballController::class, 'status'])->name('football.status');
    Route::get('/live-scores', [FootballController::class, 'liveScores'])->name('football.live-scores');
});

// Live Scores Routes
Route::prefix('live-scores')->group(function () {
    Route::get('/', function() {
        return view('live-scores');
    })->name('live-scores');
    
    Route::get('/stream', function() {
        return response()->stream(function() {
            while (true) {
                $liveMatches = Cache::get('football_live_matches', []);
                echo "data: " . json_encode([
                    'live_matches' => $liveMatches,
                    'timestamp' => now()->toISOString(),
                    'update_count' => count($liveMatches)
                ]) . "\n\n";
                
                ob_flush();
                flush();
                
                // Wait 10 seconds before next update
                sleep(10);
                
                // Break if connection closed
                if (connection_aborted()) {
                    break;
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    })->name('live-scores.stream');
});

// Events Routes
Route::prefix('events')->group(function () {
    Route::get('/', [SportsEventController::class, 'index'])->name('events.index');
    Route::get('/live', [SportsEventController::class, 'live'])->name('events.live');
    Route::get('/today', [SportsEventController::class, 'today'])->name('events.today');
    Route::get('/upcoming', [SportsEventController::class, 'upcoming'])->name('events.upcoming');
    Route::get('/finished', [SportsEventController::class, 'finished'])->name('events.finished');
    Route::get('/calendar', [SportsEventController::class, 'calendar'])->name('events.calendar');
    Route::get('/{id}/statistics', [SportsEventController::class, 'statistics'])->name('events.statistics');
    Route::get('/{id}/highlights', [SportsEventController::class, 'highlights'])->name('events.highlights');
    // IMPORTANT: This route should be LAST to avoid conflicts with other routes
    Route::get('/{id}', [EventController::class, 'show'])->name('events.show');
});

// Teams Routes
Route::prefix('teams')->group(function () {
    Route::get('/', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/{id}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/{id}/players', [TeamController::class, 'players'])->name('teams.players');
    Route::get('/{id}/schedule', [TeamController::class, 'schedule'])->name('teams.schedule');
    Route::get('/{id}/results', [TeamController::class, 'results'])->name('teams.results');
});

// Leagues Routes
Route::prefix('leagues')->group(function () {
    Route::get('/', [LeagueController::class, 'index'])->name('leagues.index');
    Route::get('/{id}', [LeagueController::class, 'show'])->name('leagues.show');
    Route::get('/{id}/standings', [LeagueController::class, 'standings'])->name('leagues.standings');
    Route::get('/{id}/schedule', [LeagueController::class, 'schedule'])->name('leagues.schedule');
    Route::get('/{id}/teams', [LeagueController::class, 'teams'])->name('leagues.teams');
});

// Players Routes
Route::prefix('players')->group(function () {
    Route::get('/', [PlayerController::class, 'index'])->name('players.index');
    Route::get('/{id}', [PlayerController::class, 'show'])->name('players.show');
    Route::get('/{id}/stats', [PlayerController::class, 'stats'])->name('players.stats');
    Route::get('/top-scorers', [PlayerController::class, 'topScorers'])->name('players.top-scorers');
    Route::get('/top-assists', [PlayerController::class, 'topAssists'])->name('players.top-assists');
});

// Today's matches route
Route::get('/today', [WebLiveScoreController::class, 'todayMatches'])->name('today.matches');
Route::get('/league/{league}', [WebLiveScoreController::class, 'leagueMatches'])->name('league.matches');
Route::get('/match/{id}', [WebLiveScoreController::class, 'matchDetails'])->name('match.details');

// Search Route
Route::get('/search', [SearchController::class, 'search'])->name('search');

// ================ COMMENT ROUTES ================

// Public comment routes
Route::get('/comments/{comment}', [CommentController::class, 'show'])->name('comments.show');
Route::get('/comments/{comment}/replies', [CommentController::class, 'getReplies'])->name('comments.replies');
Route::get('/ajax/comments', [CommentController::class, 'getComments'])->name('comments.ajax');

// Authenticated comment routes
Route::middleware(['auth'])->group(function () {
    Route::post('/comments', [CommentController::class, 'store'])->name('comments.store');
    Route::put('/comments/{comment}', [CommentController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    Route::post('/comments/{comment}/like', [CommentController::class, 'like'])->name('comments.like');
    Route::post('/comments/{comment}/pin', [CommentController::class, 'pin'])->name('comments.pin');
    Route::post('/comments/{comment}/report', [CommentController::class, 'report'])->name('comments.report');
    Route::post('/comments/{comment}/reply', [CommentController::class, 'reply'])->name('comments.reply');
});

// ================ AUTHENTICATED USER ROUTES ================
Route::middleware(['auth'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    
    // Profile routes
    Route::prefix('profile')->group(function () {
        Route::get('/', [DashboardController::class, 'profile'])->name('profile');
        Route::put('/', [DashboardController::class, 'updateProfile'])->name('profile.update');
        Route::put('/preferences', [DashboardController::class, 'updatePreferences'])->name('profile.preferences');
        Route::put('/password', [DashboardController::class, 'changePassword'])->name('profile.password');
        Route::get('/activity', [DashboardController::class, 'activity'])->name('profile.activity');
        Route::get('/favorites', [DashboardController::class, 'favorites'])->name('profile.favorites');
        Route::get('/notifications', [DashboardController::class, 'notifications'])->name('profile.notifications');
    });
    
    // Favorites
    Route::prefix('favorites')->group(function () {
        Route::post('/event/{id}', [FavoriteController::class, 'toggleEvent'])->name('favorites.event');
        Route::post('/team/{id}', [FavoriteController::class, 'toggleTeam'])->name('favorites.team');
        Route::post('/player/{id}', [FavoriteController::class, 'togglePlayer'])->name('favorites.player');
        Route::post('/league/{id}', [FavoriteController::class, 'toggleLeague'])->name('favorites.league');
        Route::get('/', [FavoriteController::class, 'index'])->name('favorites.index');
    });
    
    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('notifications.delete');
        Route::get('/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    });
    
    // Event interactions
    Route::post('/events/{id}/subscribe', [SportsEventController::class, 'subscribe'])->name('events.subscribe');
    Route::post('/events/{id}/unsubscribe', [SportsEventController::class, 'unsubscribe'])->name('events.unsubscribe');
    Route::post('/events/{id}/predict', [SportsEventController::class, 'predict'])->name('events.predict');
    Route::post('/events/{id}/vote-mvp', [SportsEventController::class, 'voteMVP'])->name('events.vote-mvp');
    Route::post('/events/{id}/rate', [SportsEventController::class, 'rate'])->name('events.rate');
    
    // Team interactions
    Route::post('/teams/{id}/follow', [TeamController::class, 'follow'])->name('teams.follow');
    Route::post('/teams/{id}/unfollow', [TeamController::class, 'unfollow'])->name('teams.unfollow');
});

// ================ API ROUTES ================
Route::prefix('api')->group(function () {
    // Public API
    Route::get('/live-scores', [LiveScoreController::class, 'getLiveScores'])->name('api.live-scores');
    Route::get('/football/live', [LiveScoreController::class, 'getFootballLive'])->name('api.football.live');
    Route::post('/refresh-live-scores', [LiveScoreController::class, 'refreshLiveScores'])->name('api.refresh-live-scores');
    
    // Today's matches
    Route::get('/matches/today', [LiveScoreController::class, 'getTodayMatches'])->name('api.matches.today');
    
    // League matches
    Route::get('/league/{leagueCode}/matches', [LiveScoreController::class, 'getLeagueMatches'])->name('api.league.matches');
    
    // Sync status
    Route::get('/sync/status', function() {
        return response()->json([
            'success' => true,
            'last_sync' => Cache::get('live_matches_last_update', 'Never'),
            'last_check' => Cache::get('live_matches_last_check', 'Never'),
            'has_live_matches' => Cache::get('football_live_matches') ? true : false,
            'cache_status' => [
                'live_matches' => Cache::has('football_live_matches') ? 'Cached' : 'Not cached',
                'last_update' => Cache::has('live_matches_last_update') ? 'Cached' : 'Not cached',
            ],
            'timestamp' => now()->toDateTimeString()
        ]);
    })->name('api.sync.status');
    
    // Existing API routes (keep them)
    Route::get('/today-events', [ApiSportsEventController::class, 'todayEvents'])->name('api.today-events');
    Route::get('/upcoming-events', [ApiSportsEventController::class, 'upcomingEvents'])->name('api.upcoming-events');
    Route::get('/event/{id}', [ApiSportsEventController::class, 'getEvent'])->name('api.event.get');
    
    // Football API (existing)
    Route::prefix('football')->group(function () {
        Route::get('/competitions', [FootballDataController::class, 'getCompetitions']);
        Route::get('/matches', [FootballDataController::class, 'getMatches']);
        Route::get('/live', [FootballDataController::class, 'getLiveMatches']);
        Route::get('/today', [FootballDataController::class, 'getTodayMatches']);
        Route::get('/status', [FootballDataController::class, 'getApiStatus']);
    });
});

// ================ ADMIN ROUTES ================
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    
    // Events Management
    Route::prefix('events')->name('admin.events.')->group(function () {
        Route::get('/', [AdminController::class, 'manageEvents'])->name('index');
        Route::get('/create', [AdminController::class, 'createEvent'])->name('create');
        Route::post('/', [AdminController::class, 'storeEvent'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editEvent'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateEvent'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deleteEvent'])->name('delete');
    });
    
    // Comments Moderation
    Route::prefix('comments')->name('admin.comments.')->group(function () {
        Route::get('/', [AdminController::class, 'moderateComments'])->name('index');
        Route::post('/{id}/approve', [AdminController::class, 'approveComment'])->name('approve');
        Route::post('/{id}/reject', [AdminController::class, 'rejectComment'])->name('reject');
        Route::post('/{id}/delete', [AdminController::class, 'deleteComment'])->name('delete');
    });
});

// ================ DEBUG/DEVELOPMENT ROUTES ================
if (app()->environment('local')) {
    Route::get('/debug/comments/{id}', function($id) {
        $comment = \App\Models\Comment::with(['user', 'replies.user'])->find($id);
        dd($comment);
    });
    
    Route::get('/clear-cache', function() {
        \Illuminate\Support\Facades\Artisan::call('cache:clear');
        \Illuminate\Support\Facades\Artisan::call('config:clear');
        \Illuminate\Support\Facades\Artisan::call('view:clear');
        return 'Cache cleared';
    });
    
    Route::get('/test-live-scores', function() {
        $controller = new \App\Http\Controllers\Api\LiveScoreController();
        return $controller->getLiveScores(new \Illuminate\Http\Request());
    });
    
    Route::get('/test-sync', function() {
        \Illuminate\Support\Facades\Artisan::call('sports:sync --sport=soccer --live --debug');
        return 'Sync command executed';
    });
}