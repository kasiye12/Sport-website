<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\SportsEvent;
use App\Models\Team;
use App\Models\League;
use App\Models\Comment;
use App\Models\News;
use App\Models\NewsCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;

class AdminController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
        
        // Admin check middleware
        $this->middleware(function ($request, $next) {
            if (!auth()->check()) {
                return redirect()->route('login');
            }
            
            // Check if user is admin using role or is_admin field
            $user = auth()->user();
            if (($user->role !== 'admin' && $user->role !== 'superadmin') && !($user->is_admin ?? false)) {
                abort(403, 'Unauthorized access. Admin privileges required.');
            }
            
            return $next($request);
        });
    }

    /**
     * Helper method to count news comments
     *
     * @return int
     */
    private function getNewsCommentsCount()
    {
        try {
            // Check if comments table exists
            if (!Schema::hasTable('comments')) {
                return 0;
            }
            
            // Use polymorphic relationship first (based on your JSON response)
            if (Schema::hasColumn('comments', 'commentable_type') && 
                Schema::hasColumn('comments', 'commentable_id')) {
                return Comment::where('commentable_type', 'App\Models\News')->count();
            }
            
            // Fallback to direct news_id if exists
            if (Schema::hasColumn('comments', 'news_id')) {
                return Comment::whereNotNull('news_id')->count();
            }
            
            return 0;
        } catch (\Exception $e) {
            // Log error if needed
            // \Log::error('Error counting news comments: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Delete a news comment.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function deleteNewsComment($id)
    {
        $comment = Comment::findOrFail($id);
        
        // Verify this is a news comment
        if (!$this->isNewsComment($comment)) {
            return redirect()->route('admin.news.comments')
                ->with('error', 'This comment is not associated with news.');
        }
        
        $comment->delete();
        
        return redirect()->route('admin.news.comments')
            ->with('success', 'Comment deleted successfully!');
    }

    /**
     * Check if comment is a news comment
     */
    private function isNewsComment($comment)
    {
        try {
            $columns = Schema::getColumnListing('comments');
            
            if (in_array('news_id', $columns) && $comment->news_id) {
                return true;
            }
            
            if (in_array('commentable_type', $columns) && $comment->commentable_type == 'App\Models\News') {
                return true;
            }
            
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Display admin dashboard.
     *
     * @return \Illuminate\View\View
     */
    public function dashboard()
    {
        $stats = [
            'total_users' => User::count(),
            'active_users' => User::where('last_login_at', '>=', now()->subDays(30))->count(),
            'total_events' => SportsEvent::count(),
            'live_events' => SportsEvent::where('status', 'live')->count(),
            'total_teams' => Team::count(),
            'total_leagues' => League::count(),
            'new_users_today' => User::whereDate('created_at', today())->count(),
            'total_comments' => Comment::count(),
            'pending_comments' => Comment::where('is_approved', false)->count(),
            
            // News statistics
            'total_news' => News::count(),
            'published_news' => News::where('status', 'published')->count(),
            'draft_news' => News::where('status', 'draft')->count(),
            'news_views' => News::sum('view_count') ?? 0,
            
            // News comments - using helper method
            'news_comments' => $this->getNewsCommentsCount(),
        ];

        $recentUsers = User::orderBy('created_at', 'desc')
            ->take(5)
            ->get();

        $recentEvents = SportsEvent::with(['homeTeam', 'awayTeam', 'league'])
            ->orderBy('event_date', 'desc')
            ->take(5)
            ->get();

        // Recent news articles
        $recentNews = News::with('categories')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get()
            ->map(function($news) {
                // Manually add comment_count if needed
                if (!isset($news->comment_count)) {
                    try {
                        // Use polymorphic relationship
                        $news->comment_count = Comment::where('commentable_type', 'App\Models\News')
                            ->where('commentable_id', $news->id)
                            ->count();
                    } catch (\Exception $e) {
                        $news->comment_count = 0;
                    }
                }
                return $news;
            });

        // News categories with count - fixed to use simple orderBy
        $newsCategories = NewsCategory::withCount('news')
            ->orderByDesc('news_count')
            ->take(5)
            ->get();

        return view('admin.dashboard', compact(
            'stats', 
            'recentUsers', 
            'recentEvents',
            'recentNews',
            'newsCategories'
        ));
    }

    // ================ NEWS MANAGEMENT METHODS ================

    /**
     * Display news management page.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function manageNews(Request $request)
    {
        $query = News::query();
        
        // Apply status filter
        if ($request->filled('status')) {
            if ($request->status == 'draft') {
                $query->where('status', 'draft');
            } elseif ($request->status == 'published') {
                $query->where('status', 'published')
                      ->where('published_at', '<=', now());
            } elseif ($request->status == 'archived') {
                $query->where('status', 'archived');
            }
        }
        
        // Apply type filter
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        
        // Apply category filter - using NewsCategory model
        if ($request->filled('category')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('news_categories.id', $request->category);
            });
        }
        
        // Apply featured filter
        if ($request->filled('featured')) {
            $query->where('is_featured', $request->featured == 'yes');
        }
        
        // Apply breaking news filter
        if ($request->filled('breaking')) {
            $query->where('is_breaking', $request->breaking == 'yes');
        }
        
        // Apply date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }
        
        // Apply author filter
        if ($request->filled('author')) {
            $query->where('user_id', $request->author);
        }
        
        // Apply search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', '%' . $search . '%')
                  ->orWhere('content', 'like', '%' . $search . '%')
                  ->orWhere('excerpt', 'like', '%' . $search . '%')
                  ->orWhere('slug', 'like', '%' . $search . '%');
            });
        }
        
        // Load relationships - match your model structure
        $query->with([
            'user' => function($q) {
                $q->select('id', 'name', 'email', 'avatar');
            },
            'categories' => function($q) {
                $q->select('news_categories.id', 'name', 'slug', 'color')
                  ->orderBy('name'); // Changed from orderBy('order') which might not exist
            }
        ]);
        
        // Apply sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        
        // Validate sort columns
        $validSortColumns = [
            'created_at', 'updated_at', 'published_at', 
            'view_count', 'title', 'status', 'type'
        ];
        $sortBy = in_array($sortBy, $validSortColumns) ? $sortBy : 'created_at';
        $sortOrder = in_array($sortOrder, ['asc', 'desc']) ? $sortOrder : 'desc';
        
        // Special sorting for published_at
        if ($sortBy == 'published_at') {
            $query->orderByRaw("CASE WHEN published_at IS NULL THEN 1 ELSE 0 END")
                  ->orderBy($sortBy, $sortOrder);
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }
        
        // Get paginated results
        $news = $query->paginate(20)
            ->appends($request->except('page'));
        
        // Get filter data for the view
        $categories = NewsCategory::where('is_active', true) // Changed from active() method
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'color']);
        
        // Get authors by checking which users have news articles
        $authors = User::whereIn('id', function($query) {
                $query->select('user_id')
                      ->from('news')
                      ->whereNotNull('user_id')
                      ->distinct();
            })
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
        
        return view('admin.news.index', compact('news', 'categories', 'authors'));
    }

    /**
     * Publish news article
     */
    public function publishNews($id)
    {
        $news = News::findOrFail($id);
        $news->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
        
        return redirect()->route('admin.news.index')->with('success', 'News published successfully!');
    }

    /**
     * Unpublish news article
     */
    public function unpublishNews($id)
    {
        $news = News::findOrFail($id);
        $news->update([
            'status' => 'draft',
        ]);
        
        return redirect()->route('admin.news.index')->with('success', 'News unpublished successfully!');
    }

    /**
     * Show news creation form.
     *
     * @return \Illuminate\View\View
     */
    public function createNews()
    {
        $categories = NewsCategory::orderBy('name')->get();
        $authors = User::whereIn('role', ['admin', 'editor', 'author'])
            ->orWhere('is_admin', true)
            ->orderBy('name')
            ->get();
        
        return view('admin.news.create', compact('categories', 'authors'));
    }

    /**
     * Store a new news article.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeNews(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:news'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', 'in:draft,published,archived'],
            'author_id' => ['required', 'exists:users,id'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:5120'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:news_categories,id'],
        ]);
        
        // Handle thumbnail upload
        if ($request->hasFile('thumbnail')) {
            $path = $request->file('thumbnail')->store('news-images', 'public');
            $validated['thumbnail'] = $path;
        }
        
        // Set default published_at for published articles
        if ($validated['status'] === 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }
        
        // Initialize view_count if not provided
        if (!isset($validated['view_count'])) {
            $validated['view_count'] = 0;
        }
        
        // Create news article
        $news = News::create($validated);
        
        // Attach categories
        if ($request->has('categories')) {
            $news->categories()->sync($request->categories);
        }
        
        return redirect()->route('admin.news.index')->with('success', 'News article created successfully!');
    }

    /**
     * Show news edit form.
     *
     * @param  int  $id
     * @return \Illuminate\View\View
     */
    public function editNews($id)
    {
        $news = News::with('categories')->findOrFail($id);
        $categories = NewsCategory::orderBy('name')->get();
        $authors = User::whereIn('role', ['admin', 'editor', 'author'])
            ->orWhere('is_admin', true)
            ->orderBy('name')
            ->get();
        
        return view('admin.news.edit', compact('news', 'categories', 'authors'));
    }

    /**
     * Update a news article.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateNews(Request $request, $id)
    {
        $news = News::findOrFail($id);
        
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'unique:news,slug,' . $news->id],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['required', 'string'],
            'status' => ['required', 'in:draft,published,archived'],
            'author_id' => ['required', 'exists:users,id'],
            'thumbnail' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif', 'max:5120'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:news_categories,id'],
        ]);
        
        // Handle thumbnail upload
        if ($request->hasFile('thumbnail')) {
            // Delete old thumbnail if exists
            if ($news->thumbnail) {
                Storage::disk('public')->delete($news->thumbnail);
            }
            
            $path = $request->file('thumbnail')->store('news-images', 'public');
            $validated['thumbnail'] = $path;
        } elseif ($request->has('remove_thumbnail')) {
            // Remove thumbnail
            if ($news->thumbnail) {
                Storage::disk('public')->delete($news->thumbnail);
            }
            $validated['thumbnail'] = null;
        } else {
            // Keep existing thumbnail
            unset($validated['thumbnail']);
        }
        
        // Update published_at for newly published articles
        if ($validated['status'] === 'published' && $news->status !== 'published' && empty($validated['published_at'])) {
            $validated['published_at'] = now();
        }
        
        // Update news article
        $news->update($validated);
        
        // Sync categories
        $news->categories()->sync($request->categories ?? []);
        
        return redirect()->route('admin.news.index')->with('success', 'News article updated successfully!');
    }

    /**
     * Delete a news article.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function deleteNews($id)
    {
        $news = News::findOrFail($id);
        
        // Delete thumbnail if exists
        if ($news->thumbnail) {
            Storage::disk('public')->delete($news->thumbnail);
        }
        
        $news->delete();
        
        return redirect()->route('admin.news.index')->with('success', 'News article deleted successfully!');
    }

    /**
     * Manage news categories.
     *
     * @return \Illuminate\View\View
     */
    public function manageNewsCategories()
    {
        $categories = NewsCategory::withCount('news')
            ->orderBy('name')
            ->paginate(20);
        
        return view('admin.news.categories', compact('categories'));
    }

    /**
     * Store a new news category.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeNewsCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:news_categories'],
            'slug' => ['required', 'string', 'max:255', 'unique:news_categories'],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'size:7'], // Hex color
            'is_active' => ['required', 'boolean'],
        ]);
        
        // Set default color if not provided
        if (empty($validated['color'])) {
            $validated['color'] = '#3B82F6'; // Default blue
        }
        
        NewsCategory::create($validated);
        
        return redirect()->route('admin.news.categories')->with('success', 'Category created successfully!');
    }

    /**
     * Update a news category.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function updateNewsCategory(Request $request, $id)
    {
        $category = NewsCategory::findOrFail($id);
        
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:news_categories,name,' . $category->id],
            'slug' => ['required', 'string', 'max:255', 'unique:news_categories,slug,' . $category->id],
            'description' => ['nullable', 'string', 'max:500'],
            'color' => ['nullable', 'string', 'size:7'],
            'is_active' => ['required', 'boolean'],
        ]);
        
        $category->update($validated);
        
        return redirect()->route('admin.news.categories')->with('success', 'Category updated successfully!');
    }

    /**
     * Delete a news category.
     *
     * @param  int  $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function deleteNewsCategory($id)
    {
        $category = NewsCategory::findOrFail($id);
        
        // Check if category has articles
        if ($category->news()->count() > 0) {
            return redirect()->route('admin.news.categories')
                ->with('error', 'Cannot delete category with existing articles. Please reassign articles first.');
        }
        
        $category->delete();
        
        return redirect()->route('admin.news.categories')->with('success', 'Category deleted successfully!');
    }

    /**
     * Display news comments for moderation.
     */
    public function manageNewsComments(Request $request)
    {
        $query = Comment::with(['user', 'commentable', 'replies.user'])
            ->where(function($q) {
                // Filter only news comments using polymorphic relationship
                if (Schema::hasColumn('comments', 'commentable_type')) {
                    $q->where('commentable_type', 'App\Models\News');
                } elseif (Schema::hasColumn('comments', 'news_id')) {
                    $q->whereNotNull('news_id');
                }
            })
            ->whereNull('parent_id') // Only show parent comments in main list
            ->orderBy('created_at', 'desc');
        
        // Apply status filter
        if ($request->has('status') && in_array($request->status, ['pending', 'approved', 'rejected'])) {
            if ($request->status == 'pending') {
                $query->where('is_approved', false)->where('is_rejected', false);
            } elseif ($request->status == 'approved') {
                $query->where('is_approved', true);
            } elseif ($request->status == 'rejected') {
                $query->where('is_rejected', true);
            }
        }
        
        // Apply type filter (if you have polymorphic comments)
        if ($request->has('type')) {
            if ($request->type == 'news') {
                $query->where('commentable_type', 'App\Models\News');
            } elseif ($request->type == 'event') {
                $query->where('commentable_type', 'App\Models\SportsEvent');
            }
        }
        
        // Apply search filter
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('content', 'like', "%{$search}%")
                  ->orWhereHas('user', function($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('commentable', function($q) use ($search) {
                      $q->where('title', 'like', "%{$search}%");
                  });
            });
        }
        
        $comments = $query->paginate(20)->appends($request->except('page'));
        
        return view('admin.news.comments', compact('comments'));
    }

    /**
     * Approve a news comment.
     */
    public function approveNewsComment($id)
    {
        $comment = Comment::findOrFail($id);
        
        // Verify this is a news comment
        if (!$this->isNewsComment($comment)) {
            return redirect()->route('admin.news.comments')
                ->with('error', 'This comment is not associated with news.');
        }
        
        $comment->update([
            'is_approved' => true,
            'is_rejected' => false,
            'status' => 'approved',
            'moderated_by' => auth()->id(),
            'moderated_at' => now(),
        ]);
        
        return redirect()->route('admin.news.comments')
            ->with('success', 'Comment approved successfully!');
    }

    /**
     * Reject a news comment.
     */
    public function rejectNewsComment($id)
    {
        $comment = Comment::findOrFail($id);
        
        // Verify this is a news comment
        if (!$this->isNewsComment($comment)) {
            return redirect()->route('admin.news.comments')
                ->with('error', 'This comment is not associated with news.');
        }
        
        $comment->update([
            'is_approved' => false,
            'is_rejected' => true,
            'status' => 'rejected',
            'moderated_by' => auth()->id(),
            'moderated_at' => now(),
        ]);
        
        return redirect()->route('admin.news.comments')
            ->with('success', 'Comment rejected successfully!');
    }

    /**
     * Feature a news comment.
     */
    public function featureNewsComment($id)
    {
        $comment = Comment::findOrFail($id);
        
        // Verify this is a news comment
        if (!$this->isNewsComment($comment)) {
            return redirect()->route('admin.news.comments')
                ->with('error', 'This comment is not associated with news.');
        }
        
        // Only approved comments can be featured
        if (!$comment->is_approved) {
            return redirect()->route('admin.news.comments')
                ->with('error', 'Only approved comments can be featured.');
        }
        
        $comment->update([
            'is_featured' => true,
            'featured_at' => now(),
        ]);
        
        return redirect()->route('admin.news.comments')
            ->with('success', 'Comment featured successfully!');
    }

    /**
     * Unfeature a news comment.
     */
    public function unfeatureNewsComment($id)
    {
        $comment = Comment::findOrFail($id);
        
        // Verify this is a news comment
        if (!$this->isNewsComment($comment)) {
            return redirect()->route('admin.news.comments')
                ->with('error', 'This comment is not associated with news.');
        }
        
        $comment->update([
            'is_featured' => false,
        ]);
        
        return redirect()->route('admin.news.comments')
            ->with('success', 'Comment unfeatured successfully!');
    }

    /**
     * Bulk news actions.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function bulkNewsActions(Request $request)
    {
        $request->validate([
            'action' => ['required', 'in:publish,draft,archive,delete'],
            'ids' => ['required', 'array'],
            'ids.*' => ['exists:news,id'],
        ]);
        
        $action = $request->action;
        $ids = $request->ids;
        
        switch ($action) {
            case 'publish':
                News::whereIn('id', $ids)->update([
                    'status' => 'published',
                    'published_at' => now(),
                ]);
                $message = count($ids) . ' article(s) published successfully!';
                break;
                
            case 'draft':
                News::whereIn('id', $ids)->update(['status' => 'draft']);
                $message = count($ids) . ' article(s) moved to drafts!';
                break;
                
            case 'archive':
                News::whereIn('id', $ids)->update(['status' => 'archived']);
                $message = count($ids) . ' article(s) archived!';
                break;
                
            case 'delete':
                $newsArticles = News::whereIn('id', $ids)->get();
                foreach ($newsArticles as $news) {
                    if ($news->thumbnail) {
                        Storage::disk('public')->delete($news->thumbnail);
                    }
                    $news->delete();
                }
                $message = count($ids) . ' article(s) deleted successfully!';
                break;
        }
        
        return redirect()->route('admin.news.index')->with('success', $message);
    }

    // ================ USER MANAGEMENT METHODS ================

    /**
     * Display all users.
     */
    public function manageUsers(Request $request)
    {
        $query = User::query();
        
        // Apply filters
        if ($request->has('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }
        
        if ($request->has('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        
        // Apply sorting
        switch ($request->get('sort', 'newest')) {
            case 'oldest':
                $query->orderBy('created_at', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
        }
        
        $users = $query->paginate(15)->appends($request->except('page'));
        
        // Calculate statistics
        $stats = [
            'totalUsers' => User::count(),
            'adminCount' => User::whereIn('role', ['admin', 'superadmin'])->count(),
            'activeUsers' => User::where('is_active', true)->count(),
            'newUsersToday' => User::whereDate('created_at', today())->count(),
        ];
        
        return view('admin.users.index', array_merge(compact('users'), $stats));
    }

    /**
     * Show user edit form.
     */
    public function editUser($id)
    {
        $user = User::findOrFail($id);
        $roles = ['user', 'editor', 'admin', 'superadmin', 'author'];
        
        return view('admin.users.edit', compact('user', 'roles'));
    }

    /**
     * Update user information.
     */
    public function updateUser(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Don't allow demoting yourself
        if ($user->id === auth()->id() && $request->role !== 'admin' && $request->role !== 'superadmin') {
            return redirect()->back()->with('error', 'You cannot change your own admin status!');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'role' => ['required', 'string', 'in:user,editor,admin,superadmin,author'],
            'is_active' => ['required', 'boolean'],
        ]);

        $user->update($validated);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully!');
    }

    /**
     * Delete a user.
     */
    public function deleteUser($id)
    {
        $user = User::findOrFail($id);
        
        // Don't allow self-deletion
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')->with('error', 'You cannot delete your own account!');
        }

        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully!');
    }

    /**
     * Show user details/view page.
     */
    public function showUser($id)
    {
        $user = User::with(['comments', 'favorites'])->findOrFail($id);
        $recentActivity = $this->getUserRecentActivity($user);
        
        return view('admin.users.show', compact('user', 'recentActivity'));
    }

    /**
     * Reset user password form.
     */
    public function resetPasswordForm($id)
    {
        $user = User::findOrFail($id);
        
        // Don't allow resetting your own password via admin (security)
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.edit', $id)
                ->with('error', 'Please use the profile page to change your own password.');
        }
        
        return view('admin.users.reset-password', compact('user'));
    }

    /**
     * Reset user password.
     */
    public function resetPassword(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        // Don't allow resetting your own password via admin (security)
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.edit', $id)
                ->with('error', 'Please use the profile page to change your own password.');
        }
        
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'notify_user' => ['boolean'],
        ]);
        
        // Update password using bcrypt helper
        $user->update([
            'password' => bcrypt($validated['password']),
            'password_changed_at' => now(),
        ]);
        
        // Send notification if requested
        if ($request->boolean('notify_user')) {
            // You can implement email notification here
            // Mail::to($user->email)->send(new PasswordResetNotification($validated['password']));
        }
        
        return redirect()->route('admin.users.edit', $id)
            ->with('success', 'Password has been reset successfully!');
    }

    /**
     * Toggle user admin status.
     */
    public function toggleAdmin($id)
    {
        $user = User::findOrFail($id);
        
        // Don't allow demoting yourself
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot change your own admin status!');
        }

        // Toggle between admin and user roles
        if (in_array($user->role, ['admin', 'superadmin'])) {
            $user->update(['role' => 'user']);
            $message = 'User admin privileges removed!';
        } else {
            $user->update(['role' => 'admin']);
            $message = 'User granted admin privileges!';
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Export users to CSV.
     */
    public function exportUsers(Request $request)
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="users_' . date('Y-m-d_H-i-s') . '.csv"',
        ];

        $callback = function() use ($request) {
            $handle = fopen('php://output', 'w');
            
            // Add CSV headers
            fputcsv($handle, [
                'ID', 'Name', 'Email', 'Role', 'Status', 
                'Last Login', 'Created At', 'Updated At'
            ]);
            
            // Build query with filters
            $query = User::query();
            
            if ($request->has('role') && $request->role !== 'all') {
                $query->where('role', $request->role);
            }
            
            if ($request->has('status')) {
                if ($request->status === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->status === 'inactive') {
                    $query->where('is_active', false);
                }
            }
            
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }
            
            // Get filtered users
            $users = $query->get();
            
            // Add data rows
            foreach ($users as $user) {
                fputcsv($handle, [
                    $user->id,
                    $user->name,
                    $user->email,
                    ucfirst($user->role),
                    $user->is_active ? 'Active' : 'Inactive',
                    $user->last_login_at ? $user->last_login_at->format('Y-m-d H:i:s') : 'Never',
                    $user->created_at->format('Y-m-d H:i:s'),
                    $user->updated_at->format('Y-m-d H:i:s'),
                ]);
            }
            
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Toggle user status.
     */
    public function toggleUserStatus($id)
    {
        try {
            $user = User::findOrFail($id);
            
            // Don't allow deactivating yourself
            if ($user->id === auth()->id()) {
                return response()->json([
                    'success' => false,
                    'message' => 'You cannot change your own status'
                ], 403);
            }
            
            $user->update([
                'is_active' => !$user->is_active
            ]);
            
            return response()->json([
                'success' => true,
                'newStatus' => $user->is_active,
                'message' => 'User status updated successfully'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating user status'
            ], 500);
        }
    }

    // ================ EVENT MANAGEMENT METHODS ================

    /**
     * Display all events.
     */
    public function manageEvents(Request $request)
    {
        $query = SportsEvent::with(['homeTeam', 'awayTeam', 'league']);
        
        // Apply filters
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }
        
        if ($request->has('league') && $request->league !== 'all') {
            $query->where('league_id', $request->league);
        }
        
        if ($request->has('date')) {
            $query->whereDate('event_date', $request->date);
        }
        
        $events = $query->orderBy('event_date', 'desc')
            ->paginate(20)
            ->appends($request->except('page'));

        $teams = Team::orderBy('name')->get();
        $leagues = League::orderBy('name')->get();

        return view('admin.events.index', compact('events', 'teams', 'leagues'));
    }

    /**
     * Show event creation form.
     */
    public function createEvent()
    {
        $teams = Team::orderBy('name')->get();
        $leagues = League::orderBy('name')->get();

        return view('admin.events.create', compact('teams', 'leagues'));
    }

    /**
     * Store a new event.
     */
    public function storeEvent(Request $request)
    {
        $validated = $request->validate([
            'home_team_id' => ['required', 'exists:teams,id'],
            'away_team_id' => ['required', 'exists:teams,id', 'different:home_team_id'],
            'league_id' => ['required', 'exists:leagues,id'],
            'event_date' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:scheduled,live,finished,postponed,cancelled'],
            'home_team_score' => ['nullable', 'integer', 'min:0'],
            'away_team_score' => ['nullable', 'integer', 'min:0'],
            'broadcast_channel' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        SportsEvent::create($validated);

        return redirect()->route('admin.events.index')->with('success', 'Event created successfully!');
    }

    /**
     * Show event edit form.
     */
    public function editEvent($id)
    {
        $event = SportsEvent::findOrFail($id);
        $teams = Team::orderBy('name')->get();
        $leagues = League::orderBy('name')->get();

        return view('admin.events.edit', compact('event', 'teams', 'leagues'));
    }

    /**
     * Update an event.
     */
    public function updateEvent(Request $request, $id)
    {
        $event = SportsEvent::findOrFail($id);

        $validated = $request->validate([
            'home_team_id' => ['required', 'exists:teams,id'],
            'away_team_id' => ['required', 'exists:teams,id', 'different:home_team_id'],
            'league_id' => ['required', 'exists:leagues,id'],
            'event_date' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:255'],
            'status' => ['required', 'in:scheduled,live,finished,postponed,cancelled'],
            'home_team_score' => ['nullable', 'integer', 'min:0'],
            'away_team_score' => ['nullable', 'integer', 'min:0'],
            'broadcast_channel' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $event->update($validated);

        return redirect()->route('admin.events.index')->with('success', 'Event updated successfully!');
    }

    /**
     * Delete an event.
     */
    public function deleteEvent($id)
    {
        $event = SportsEvent::findOrFail($id);
        $event->delete();

        return redirect()->route('admin.events.index')->with('success', 'Event deleted successfully!');
    }

    // ================ COMMENT MODERATION METHODS ================

    /**
     * Display comments for moderation.
     */
    public function moderateComments()
    {
        // Check your database structure
        $columns = Schema::getColumnListing('comments');
        
        $query = Comment::with(['user']);
        
        // Load the appropriate relationship based on your database structure
        if (in_array('event_id', $columns)) {
            // If you have event_id column
            $query->with(['event' => function($q) {
                $q->withTrashed(); // Include deleted events if using soft deletes
            }]);
        } elseif (in_array('commentable_type', $columns)) {
            // If using polymorphic relationships
            $query->with(['commentable' => function($q) {
                $q->withTrashed(); // Include deleted models if using soft deletes
            }]);
        }
        
        $comments = $query->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.comments.index', compact('comments'));
    }

    /**
     * Approve a comment.
     */
    public function approveComment($id)
    {
        $comment = Comment::findOrFail($id);
        $comment->update([
            'is_approved' => true,
            'is_rejected' => false,
            'moderated_by' => auth()->id(),
            'moderated_at' => now(),
        ]);

        return redirect()->route('admin.comments.index')->with('success', 'Comment approved!');
    }

    /**
     * Reject a comment.
     */
    public function rejectComment($id)
    {
        $comment = Comment::findOrFail($id);
        $comment->update([
            'is_approved' => false,
            'is_rejected' => true,
            'moderated_by' => auth()->id(),
            'moderated_at' => now(),
        ]);

        return redirect()->route('admin.comments.index')->with('success', 'Comment rejected!');
    }

    // ================ ANALYTICS & SETTINGS METHODS ================

    /**
     * Display system analytics.
     */
    public function analytics()
    {
        // User growth over time
        $userGrowth = User::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count')
        )
        ->where('created_at', '>=', now()->subDays(30))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        // Event statistics
        $eventStats = SportsEvent::select(
            DB::raw('status'),
            DB::raw('COUNT(*) as count')
        )
        ->groupBy('status')
        ->get();

        // News statistics
        $newsStats = News::select(
            DB::raw('status'),
            DB::raw('COUNT(*) as count')
        )
        ->groupBy('status')
        ->get();

        // Recent signups
        $recentSignups = User::select(
            DB::raw('DATE(created_at) as date'),
            DB::raw('COUNT(*) as count')
        )
        ->where('created_at', '>=', now()->subDays(7))
        ->groupBy('date')
        ->orderBy('date')
        ->get();

        // Top commented events
        $topCommentedEvents = Comment::select(
            'commentable_id',
            DB::raw('COUNT(*) as comment_count')
        )
        ->where('commentable_type', 'App\Models\SportsEvent')
        ->groupBy('commentable_id')
        ->orderBy('comment_count', 'desc')
        ->take(10)
        ->get()
        ->map(function($item) {
            $item->event = SportsEvent::find($item->commentable_id);
            return $item;
        });

        // Top commented news
        $topCommentedNews = Comment::select(
            'commentable_id',
            DB::raw('COUNT(*) as comment_count')
        )
        ->where('commentable_type', 'App\Models\News')
        ->groupBy('commentable_id')
        ->orderBy('comment_count', 'desc')
        ->take(10)
        ->get()
        ->map(function($item) {
            $item->news = News::find($item->commentable_id);
            return $item;
        });

        // Top viewed news
        $topViewedNews = News::orderBy('view_count', 'desc')
            ->take(10)
            ->get();

        return view('admin.analytics', compact(
            'userGrowth', 
            'eventStats', 
            'newsStats',
            'recentSignups', 
            'topCommentedEvents',
            'topCommentedNews',
            'topViewedNews'
        ));
    }

    /**
     * Display system settings.
     */
    public function settings()
    {
        return view('admin.settings');
    }

    // ================ HELPER METHODS ================

    /**
     * Get user recent activity.
     */
    private function getUserRecentActivity($user)
    {
        $activities = [];
        
        // Get recent comments
        $recentComments = $user->comments()
            ->with('commentable')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();
        
        // Get recent favorites
        $recentFavorites = $user->favorites()
            ->with('favorable')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();
        
        return [
            'comments' => $recentComments,
            'favorites' => $recentFavorites,
            'last_login' => $user->last_login_at,
            'login_count' => $user->login_count ?? 0,
        ];
    }
}