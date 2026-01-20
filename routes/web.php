<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SportsEventController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Api\SportsEventController as ApiSportsEventController;
use App\Http\Controllers\Api\FootballDataController;
use App\Http\Controllers\FootballController;
use App\Http\Controllers\Api\SportsEventApiController;

// Authentication routes
require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');

// ================ FOOTBALL ROUTES (UPDATED) ================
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
});

// Events Routes
Route::prefix('events')->group(function () {
    Route::get('/', [SportsEventController::class, 'index'])->name('events.index');
    Route::get('/live', [SportsEventController::class, 'live'])->name('events.live');
    Route::get('/today', [SportsEventController::class, 'today'])->name('events.today');
    Route::get('/upcoming', [SportsEventController::class, 'upcoming'])->name('events.upcoming');
    Route::get('/finished', [SportsEventController::class, 'finished'])->name('events.finished');
    Route::get('/calendar', [SportsEventController::class, 'calendar'])->name('events.calendar');
    
    // Single event routes - specific routes first
    Route::get('/{id}/statistics', [SportsEventController::class, 'statistics'])->name('events.statistics');
    Route::get('/{id}/highlights', [SportsEventController::class, 'highlights'])->name('events.highlights');
    
    // This should be LAST to avoid conflicts
    Route::get('/{id}', [SportsEventController::class, 'show'])->name('events.show');
});
// Live score updates
Route::get('/football/live-scores', [FootballController::class, 'liveScores'])->name('football.live-scores');
Route::get('/football/live/refresh', [FootballController::class, 'refreshLive'])->name('football.live.refresh');

// AJAX endpoint for live updates
Route::get('/ajax/live-updates', function() {
    return response()->json([
        'live_matches' => \App\Console\Commands\SyncSportsData::getLiveMatchesFromCache(),
        'timestamp' => now()->toDateTimeString(),
    ]);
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

// Search Route
Route::get('/search', [SearchController::class, 'search'])->name('search');

/*
|--------------------------------------------------------------------------
| AJAX API Routes (Public)
|--------------------------------------------------------------------------
*/
Route::prefix('ajax')->group(function () {
    Route::get('/live-football-scores', [HomeController::class, 'liveFootballScores']);
    Route::get('/refresh-live-scores', [HomeController::class, 'refreshLiveScores']);
    Route::get('/football-stats', [HomeController::class, 'footballStats']);
    
    // Comments - public read access
    Route::get('/events/{id}/comments', [CommentController::class, 'getEventComments'])->name('comments.get');
    Route::get('/comments/{comment}/replies', [CommentController::class, 'getReplies'])->name('comments.replies');
});

/*
|--------------------------------------------------------------------------
| Public API Routes (for mobile apps, widgets, etc.)
|--------------------------------------------------------------------------
*/
Route::prefix('api')->group(function () {
    // Sports Event API
    Route::get('/live-scores', [ApiSportsEventController::class, 'liveScores'])->name('api.live-scores');
    Route::get('/today-events', [ApiSportsEventController::class, 'todayEvents'])->name('api.today-events');
    Route::get('/upcoming-events', [ApiSportsEventController::class, 'upcomingEvents'])->name('api.upcoming-events');
    Route::get('/league/{id}/standings', [ApiSportsEventController::class, 'leagueStandings'])->name('api.league.standings');
    Route::get('/event/{id}', [ApiSportsEventController::class, 'getEvent'])->name('api.event.get');
    
    // Football Data API
    Route::prefix('football')->group(function () {
        Route::get('/competitions', [FootballDataController::class, 'getCompetitions']);
        Route::get('/competitions/{code}', [FootballDataController::class, 'getCompetition']);
        Route::get('/matches', [FootballDataController::class, 'getMatches']);
        Route::get('/live', [FootballDataController::class, 'getLiveMatches']);
        Route::get('/today', [FootballDataController::class, 'getTodayMatches']);
        Route::get('/standings/{code}', [FootballDataController::class, 'getStandings']);
        Route::get('/scorers/{code}', [FootballDataController::class, 'getScorers']);
        Route::get('/team/{id}', [FootballDataController::class, 'getTeam']);
        Route::get('/team/{id}/matches', [FootballDataController::class, 'getTeamMatches']);
        Route::get('/status', [FootballDataController::class, 'getApiStatus']);
    });
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/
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
    
    // Comments Routes
    Route::prefix('comments')->group(function () {
        Route::post('/', [CommentController::class, 'store'])->name('comments.store');
        Route::put('/{comment}', [CommentController::class, 'update'])->name('comments.update');
        Route::delete('/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
        Route::post('/{comment}/like', [CommentController::class, 'like'])->name('comments.like');
        Route::post('/{comment}/pin', [CommentController::class, 'pin'])->name('comments.pin');
        Route::post('/{comment}/report', [CommentController::class, 'report'])->name('comments.report');
        Route::post('/{comment}/reply', [CommentController::class, 'reply'])->name('comments.reply');
    });
    
    // Favorites/Bookmarks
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
        Route::put('/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences');
    });
    
    // Live Score Notifications
    Route::post('/events/{id}/subscribe', [SportsEventController::class, 'subscribe'])->name('events.subscribe');
    Route::post('/events/{id}/unsubscribe', [SportsEventController::class, 'unsubscribe'])->name('events.unsubscribe');
    Route::post('/teams/{id}/follow', [TeamController::class, 'follow'])->name('teams.follow');
    Route::post('/teams/{id}/unfollow', [TeamController::class, 'unfollow'])->name('teams.unfollow');
    
    // Predictions/Voting
    Route::post('/events/{id}/predict', [SportsEventController::class, 'predict'])->name('events.predict');
    Route::post('/events/{id}/vote-mvp', [SportsEventController::class, 'voteMVP'])->name('events.vote-mvp');
    
    // Rating
    Route::post('/events/{id}/rate', [SportsEventController::class, 'rate'])->name('events.rate');
    
    // Live score updates (authenticated only - for WebSocket simulation)
    Route::post('/api/events/{id}/update-score', [ApiSportsEventController::class, 'updateScore'])->name('api.events.update-score');
    Route::post('/api/events/{id}/simulate', [ApiSportsEventController::class, 'simulateEvent'])->name('api.events.simulate');
});

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics');
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    
    // Users Management
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [AdminController::class, 'users'])->name('index');
        Route::get('/create', [AdminController::class, 'createUser'])->name('create');
        Route::post('/', [AdminController::class, 'storeUser'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editUser'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateUser'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deleteUser'])->name('delete');
        Route::post('/{id}/ban', [AdminController::class, 'banUser'])->name('ban');
        Route::post('/{id}/unban', [AdminController::class, 'unbanUser'])->name('unban');
        Route::post('/{id}/make-admin', [AdminController::class, 'makeAdmin'])->name('make-admin');
        Route::post('/{id}/make-moderator', [AdminController::class, 'makeModerator'])->name('make-moderator');
    });
    
    // Events Management
    Route::prefix('events')->name('events.')->group(function () {
        Route::get('/', [AdminController::class, 'manageEvents'])->name('index');
        Route::get('/create', [AdminController::class, 'createEvent'])->name('create');
        Route::post('/', [AdminController::class, 'storeEvent'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editEvent'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateEvent'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deleteEvent'])->name('delete');
        Route::post('/{id}/simulate', [AdminController::class, 'simulateEvent'])->name('simulate');
        Route::post('/{id}/update-score', [AdminController::class, 'updateEventScore'])->name('update-score');
        Route::post('/{id}/cancel', [AdminController::class, 'cancelEvent'])->name('cancel');
        Route::post('/{id}/postpone', [AdminController::class, 'postponeEvent'])->name('postpone');
        Route::post('/bulk-update', [AdminController::class, 'bulkUpdateEvents'])->name('bulk-update');
        Route::get('/import', [AdminController::class, 'importEvents'])->name('import');
        Route::post('/import', [AdminController::class, 'processImport'])->name('import.process');
    });
    
    // Teams Management
    Route::prefix('teams')->name('teams.')->group(function () {
        Route::get('/', [AdminController::class, 'manageTeams'])->name('index');
        Route::get('/create', [AdminController::class, 'createTeam'])->name('create');
        Route::post('/', [AdminController::class, 'storeTeam'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editTeam'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateTeam'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deleteTeam'])->name('delete');
        Route::post('/{id}/upload-logo', [AdminController::class, 'uploadTeamLogo'])->name('upload-logo');
    });
    
    // Leagues Management
    Route::prefix('leagues')->name('leagues.')->group(function () {
        Route::get('/', [AdminController::class, 'manageLeagues'])->name('index');
        Route::get('/create', [AdminController::class, 'createLeague'])->name('create');
        Route::post('/', [AdminController::class, 'storeLeague'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editLeague'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateLeague'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deleteLeague'])->name('delete');
        Route::post('/{id}/upload-logo', [AdminController::class, 'uploadLeagueLogo'])->name('upload-logo');
    });
    
    // Players Management
    Route::prefix('players')->name('players.')->group(function () {
        Route::get('/', [AdminController::class, 'managePlayers'])->name('index');
        Route::get('/create', [AdminController::class, 'createPlayer'])->name('create');
        Route::post('/', [AdminController::class, 'storePlayer'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editPlayer'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updatePlayer'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deletePlayer'])->name('delete');
        Route::post('/{id}/upload-photo', [AdminController::class, 'uploadPlayerPhoto'])->name('upload-photo');
        Route::post('/{id}/update-stats', [AdminController::class, 'updatePlayerStats'])->name('update-stats');
    });
    
    // Comments/Content Moderation
    Route::prefix('moderation')->name('moderation.')->group(function () {
        Route::get('/comments', [AdminController::class, 'moderateComments'])->name('comments');
        Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
        Route::post('/comments/{id}/approve', [AdminController::class, 'approveComment'])->name('comments.approve');
        Route::post('/comments/{id}/reject', [AdminController::class, 'rejectComment'])->name('comments.reject');
        Route::post('/comments/{id}/delete', [AdminController::class, 'deleteComment'])->name('comments.delete');
        Route::get('/users/{id}/comments', [AdminController::class, 'userComments'])->name('user.comments');
    });
    
    // Football API Management
    Route::prefix('football-api')->name('football-api.')->group(function () {
        Route::get('/', [AdminController::class, 'footballApi'])->name('index');
        Route::put('/settings', [AdminController::class, 'updateFootballApiSettings'])->name('settings.update');
        Route::post('/sync', [AdminController::class, 'syncFootballData'])->name('sync');
        Route::get('/status', [AdminController::class, 'footballApiStatus'])->name('status');
        Route::post('/clear-cache', [AdminController::class, 'clearFootballCache'])->name('clear-cache');
    });
    
    // System Settings
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [AdminController::class, 'settings'])->name('index');
        Route::put('/', [AdminController::class, 'updateSettings'])->name('update');
        Route::get('/email', [AdminController::class, 'emailSettings'])->name('email');
        Route::put('/email', [AdminController::class, 'updateEmailSettings'])->name('email.update');
        Route::get('/notifications', [AdminController::class, 'notificationSettings'])->name('notifications');
        Route::put('/notifications', [AdminController::class, 'updateNotificationSettings'])->name('notifications.update');
        Route::get('/api', [AdminController::class, 'apiSettings'])->name('api');
        Route::put('/api', [AdminController::class, 'updateApiSettings'])->name('api.update');
    });
    
    // Backup & Maintenance
    Route::prefix('maintenance')->name('maintenance.')->group(function () {
        Route::get('/', [AdminController::class, 'maintenance'])->name('index');
        Route::post('/clear-cache', [AdminController::class, 'clearCache'])->name('clear-cache');
        Route::post('/optimize', [AdminController::class, 'optimize'])->name('optimize');
        Route::post('/backup', [AdminController::class, 'backup'])->name('backup');
        Route::get('/logs', [AdminController::class, 'logs'])->name('logs');
        Route::delete('/logs', [AdminController::class, 'clearLogs'])->name('clear-logs');
    });
    
    // Live Updates Control
    Route::prefix('live')->name('live.')->group(function () {
        Route::get('/', [AdminController::class, 'liveControl'])->name('index');
        Route::post('/update/{id}', [AdminController::class, 'liveUpdate'])->name('update');
        Route::post('/broadcast/{id}', [AdminController::class, 'broadcastUpdate'])->name('broadcast');
        Route::get('/stats', [AdminController::class, 'liveStats'])->name('stats');
    });
    
    // API Keys
    Route::prefix('api-keys')->name('api-keys.')->group(function () {
        Route::get('/', [AdminController::class, 'apiKeys'])->name('index');
        Route::post('/', [AdminController::class, 'generateApiKey'])->name('generate');
        Route::delete('/{id}', [AdminController::class, 'revokeApiKey'])->name('revoke');
    });
});

/*
|--------------------------------------------------------------------------
| Moderator Routes
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'moderator'])->prefix('moderator')->name('moderator.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'moderatorDashboard'])->name('dashboard');
    
    // Comment moderation
    Route::prefix('comments')->name('comments.')->group(function () {
        Route::get('/', [AdminController::class, 'moderateComments'])->name('index');
        Route::post('/{id}/approve', [AdminController::class, 'approveComment'])->name('approve');
        Route::post('/{id}/reject', [AdminController::class, 'rejectComment'])->name('reject');
        Route::post('/{id}/pin', [AdminController::class, 'pinComment'])->name('pin');
        Route::post('/{id}/delete', [AdminController::class, 'deleteComment'])->name('delete');
    });
    
    // User reports
    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::post('/reports/{id}/resolve', [AdminController::class, 'resolveReport'])->name('reports.resolve');
});

/*
|--------------------------------------------------------------------------
| Debug Routes (remove in production)
|--------------------------------------------------------------------------
*/
Route::get('/debug-event/{id}', function($id) {
    $event = \App\Models\SportsEvent::with(['homeTeam', 'awayTeam', 'league'])->findOrFail($id);
    
    dd([
        'is_object' => is_object($event),
        'is_array' => is_array($event),
        'class' => get_class($event),
        'homeTeam_exists' => isset($event->homeTeam),
        'homeTeam_type' => gettype($event->homeTeam),
        'raw_data' => $event->toArray()
    ]);
});

/*
|--------------------------------------------------------------------------
| Test Football API Routes (remove in production)
|--------------------------------------------------------------------------
*/
Route::get('/test-football-api', function() {
    try {
        $service = new \App\Services\Api\FootballDataService();
        $competitions = $service->getCompetitions();
        $liveMatches = $service->getMatches(['status' => 'LIVE']);
        $status = $service->getApiStatus();
        
        return response()->json([
            'success' => true,
            'competitions_count' => count($competitions),
            'live_matches_count' => count($liveMatches),
            'api_status' => $status,
            'sample_competitions' => array_slice($competitions, 0, 5),
            'sample_live_matches' => array_slice($liveMatches, 0, 2),
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});

/*
|--------------------------------------------------------------------------
| Cache Management Routes (for development)
|--------------------------------------------------------------------------
*/
Route::get('/clear-cache', function() {
    \Illuminate\Support\Facades\Artisan::call('cache:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    
    return response()->json([
        'success' => true,
        'message' => 'Cache cleared successfully'
    ]);
});

Route::get('/debug-football-api', function() {
    try {
        $apiKey = 'c586418012cb4968bec50f32c8523956';
        $client = new \GuzzleHttp\Client([
            'base_uri' => 'https://api.football-data.org/v4/',
            'headers' => [
                'X-Auth-Token' => $apiKey,
                'Accept' => 'application/json',
            ],
            'timeout' => 10.0,
        ]);
        
        // Test competitions endpoint
        $response = $client->get('/competitions');
        $statusCode = $response->getStatusCode();
        $headers = $response->getHeaders();
        $body = json_decode($response->getBody(), true);
        
        return response()->json([
            'status_code' => $statusCode,
            'headers' => [
                'x_requests_available' => $headers['X-Requests-Available-Minute'][0] ?? 'N/A',
                'x_response_time' => $headers['X-Response-Time'][0] ?? 'N/A',
            ],
            'body_keys' => array_keys($body),
            'competitions_count' => count($body['competitions'] ?? []),
            'sample_competition' => $body['competitions'][0] ?? 'none',
            'raw_response' => $body,
        ]);
        
    } catch (\Exception $e) {
        return response()->json([
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ], 500);
    }
});