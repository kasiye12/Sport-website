<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\SportsEventController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\LeagueController;
use App\Http\Controllers\EventController;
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
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\NewsController;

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
    // These use SportsEventController (which might have these methods)
    Route::get('/', [SportsEventController::class, 'index'])->name('events.index');
    Route::get('/live', [SportsEventController::class, 'live'])->name('events.live');
    Route::get('/today', [SportsEventController::class, 'today'])->name('events.today');
    Route::get('/upcoming', [SportsEventController::class, 'upcoming'])->name('events.upcoming');
    Route::get('/finished', [SportsEventController::class, 'finished'])->name('events.finished');
    Route::get('/calendar', [SportsEventController::class, 'calendar'])->name('events.calendar');
    
    // These use EventController (which you've been working on)
    Route::get('/{id}/statistics', [EventController::class, 'statistics'])->name('events.statistics');
    Route::get('/{id}/highlights', [SportsEventController::class, 'highlights'])->name('events.highlights');
    Route::get('/{id}', [EventController::class, 'show'])->name('events.show');
});

// ================ TEAMS ROUTES ================
// IMPORTANT: Define all team routes in a single prefix group to avoid conflicts
Route::prefix('teams')->group(function () {
    // Main team routes
    Route::get('/', [TeamController::class, 'index'])->name('teams.index');
    
    // Team sub-routes (must come BEFORE the general {id} route)
    Route::get('/{id}/players', [TeamController::class, 'players'])->name('teams.players');
    Route::get('/{id}/roster', [TeamController::class, 'roster'])->name('teams.roster');
    Route::get('/{id}/schedule', [TeamController::class, 'schedule'])->name('teams.schedule');
    Route::get('/{id}/results', [TeamController::class, 'results'])->name('teams.results');
    Route::get('/{id}/statistics', [TeamController::class, 'statistics'])->name('teams.statistics');
    Route::get('/slug/{slug}', [TeamController::class, 'showBySlug'])->name('teams.show.by-slug');
    
    // Team interactions (authenticated)
    Route::middleware(['auth'])->group(function () {
        Route::post('/{id}/follow', [TeamController::class, 'follow'])->name('teams.follow');
        Route::post('/{id}/unfollow', [TeamController::class, 'unfollow'])->name('teams.unfollow');
        Route::post('/{id}/favorite', [TeamController::class, 'favorite'])->name('teams.favorite');
    });
    
    // This should be LAST to avoid conflict with sub-routes
    Route::get('/{id}', [TeamController::class, 'show'])->name('teams.show');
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

// ================ NEWS ROUTES ================
Route::prefix('news')->group(function () {
    Route::get('/', [NewsController::class, 'index'])->name('news.index');
    Route::get('/search', [NewsController::class, 'search'])->name('news.search');
    Route::get('/trending', [NewsController::class, 'trending'])->name('news.trending');
    Route::get('/category/{slug}', [NewsController::class, 'category'])->name('news.category');
    Route::get('/type/{type}', [NewsController::class, 'type'])->name('news.type');
    Route::get('/team/{id}', [NewsController::class, 'teamNews'])->name('news.team');
    Route::get('/league/{id}', [NewsController::class, 'leagueNews'])->name('news.league');
    Route::get('/{slug}', [NewsController::class, 'show'])->name('news.show');
    Route::get('/rss', [NewsController::class, 'rss'])->name('news.rss');
    
    // AJAX/API endpoints
    Route::post('/{id}/comment', [NewsController::class, 'storeComment'])->name('news.comment.store');
    Route::post('/{id}/like', [NewsController::class, 'like'])->name('news.like');
    Route::post('/{id}/share', [NewsController::class, 'share'])->name('news.share');
    Route::get('/api/breaking', [NewsController::class, 'breakingNews'])->name('news.api.breaking');
    Route::get('/api/latest', [NewsController::class, 'latestNews'])->name('news.api.latest');
});

// ================ ADMIN ROUTES ================
// REMOVED 'admin' middleware - using only 'auth' for now
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    
    // Users
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/', [AdminController::class, 'manageUsers'])->name('index');
        Route::get('/{id}/edit', [AdminController::class, 'editUser'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateUser'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deleteUser'])->name('delete');
        Route::post('/{id}/toggle-admin', [AdminController::class, 'toggleAdmin'])->name('toggle-admin');
        Route::post('/{id}/toggle-status', [AdminController::class, 'toggleUserStatus'])->name('toggle-status');
        Route::get('/{id}/reset-password', [AdminController::class, 'resetPasswordForm'])->name('reset-password-form');
        Route::post('/{id}/reset-password', [AdminController::class, 'resetPassword'])->name('reset-password');
        Route::get('/export', [AdminController::class, 'exportUsers'])->name('export');
    });
    
    // Events
    Route::prefix('events')->name('events.')->group(function () {
        Route::get('/', [AdminController::class, 'manageEvents'])->name('index');
        Route::get('/create', [AdminController::class, 'createEvent'])->name('create');
        Route::post('/', [AdminController::class, 'storeEvent'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editEvent'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateEvent'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'deleteEvent'])->name('delete');
    });
    
    // News Management
    Route::prefix('news')->name('news.')->group(function () {
        // News Articles
        Route::get('/', [AdminController::class, 'manageNews'])->name('index');
        Route::get('/create', [AdminController::class, 'createNews'])->name('create');
        Route::post('/', [AdminController::class, 'storeNews'])->name('store');
        Route::get('/{id}/edit', [AdminController::class, 'editNews'])->name('edit');
        Route::put('/{id}', [AdminController::class, 'updateNews'])->name('update');
        Route::delete('/{id}', [AdminController::class, 'destroyNews'])->name('destroy');
        
        // Publish/Unpublish
        Route::post('/{id}/publish', [AdminController::class, 'publishNews'])->name('publish');
        Route::post('/{id}/unpublish', [AdminController::class, 'unpublishNews'])->name('unpublish');
        
        // Categories
        Route::get('/categories', [AdminController::class, 'manageNewsCategories'])->name('categories');
        Route::post('/categories/store', [AdminController::class, 'storeNewsCategory'])->name('categories.store');
        Route::post('/categories/update/{id}', [AdminController::class, 'updateNewsCategory'])->name('categories.update');
        Route::delete('/categories/delete/{id}', [AdminController::class, 'deleteNewsCategory'])->name('categories.delete');
        
        // News Comments
        Route::get('/comments', [AdminController::class, 'manageNewsComments'])->name('comments');
        Route::post('/comments/{id}/approve', [AdminController::class, 'approveNewsComment'])->name('comments.approve');
        Route::post('/comments/{id}/reject', [AdminController::class, 'rejectNewsComment'])->name('comments.reject');
        Route::post('/comments/{id}/feature', [AdminController::class, 'featureNewsComment'])->name('comments.feature');
        Route::post('/comments/{id}/unfeature', [AdminController::class, 'unfeatureNewsComment'])->name('comments.unfeature');
        Route::delete('/comments/{id}', [AdminController::class, 'deleteNewsComment'])->name('comments.delete');
        
        // Bulk Actions for News
        Route::post('/bulk-actions', [AdminController::class, 'bulkNewsActions'])->name('bulk-actions');
        
        // Bulk Actions for News Comments
        Route::post('/comments/bulk-approve', [AdminController::class, 'bulkApproveNewsComments'])->name('comments.bulk-approve');
        Route::post('/comments/bulk-reject', [AdminController::class, 'bulkRejectNewsComments'])->name('comments.bulk-reject');
        Route::delete('/comments/bulk-delete', [AdminController::class, 'bulkDeleteNewsComments'])->name('comments.bulk-delete');
    });
    
    // Comments (general)
    Route::prefix('comments')->name('comments.')->group(function () {
        Route::get('/', [AdminController::class, 'moderateComments'])->name('index');
        Route::post('/{id}/approve', [AdminController::class, 'approveComment'])->name('approve');
        Route::post('/{id}/reject', [AdminController::class, 'rejectComment'])->name('reject');
        Route::delete('/{id}', [AdminController::class, 'deleteComment'])->name('delete');
    });
    
    // Analytics & Settings
    Route::get('/analytics', [AdminController::class, 'analytics'])->name('analytics');
    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
});

// ================ DEBUG/DEVELOPMENT ROUTES ================
if (app()->environment('local')) {
    Route::get('/debug/teams', function() {
        // Debug the TeamController index method logic
        $controller = new TeamController();
        return $controller->index(new \Illuminate\Http\Request());
    });
    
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
    
    // Debug route to check database directly
    Route::get('/debug-db-teams', function() {
        $teams = \App\Models\Team::all();
        echo "<h1>Teams in Database</h1>";
        echo "<p>Total: " . $teams->count() . "</p>";
        
        foreach ($teams->take(10) as $team) {
            echo "<p>";
            echo "ID: " . $team->id . "<br>";
            echo "Name: " . $team->name . "<br>";
            echo "League ID: " . $team->league_id . "<br>";
            echo "League Name: " . ($team->league->name ?? 'No League') . "<br>";
            echo "Active: " . ($team->is_active ? 'Yes' : 'No') . "<br>";
            echo "</p><hr>";
        }
        
        // Check TeamController logic
        echo "<h2>TeamController Logic Test</h2>";
        
        $query = \App\Models\Team::with(['league', 'players'])
            ->withCount(['players', 'homeEvents', 'awayEvents'])
            ->whereHas('league', function($q) {
                $q->where('sport_type', 'soccer');
            });
        
        echo "<p>Query with soccer filter: " . $query->count() . " teams</p>";
        
        // Remove the filter
        $queryNoFilter = \App\Models\Team::with(['league', 'players'])
            ->withCount(['players', 'homeEvents', 'awayEvents']);
        
        echo "<p>Query without filter: " . $queryNoFilter->count() . " teams</p>";
    });
}