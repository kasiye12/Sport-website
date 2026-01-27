<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class NewsController extends Controller
{
    // Main news index
    public function index(Request $request)
{
    $perPage = $request->get('per_page', 12);
    $category = $request->get('category');
    $type = $request->get('type');
    
    $query = News::published()->with(['categories', 'user']);
    
    if ($category) {
        $query->category($category);
    }
    
    if ($type) {
        $query->type($type);
    }
    
    if ($request->has('search')) {
        $search = $request->get('search');
        $query->where(function($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
              ->orWhere('content', 'like', "%{$search}%")
              ->orWhere('excerpt', 'like', "%{$search}%");
        });
    }
    
    $news = $query->recent()->paginate($perPage);
    
    // Debug: Check what we're getting
    \Log::info('News pagination results:', [
        'total' => $news->total(),
        'count' => $news->count(),
        'items' => $news->items(),
    ]);
    $featuredNews = collect();
    $breakingNews = collect();
    $categories = collect();
    
    // // Get featured and breaking news
    // $featuredNews = Cache::remember('featured_news', 3600, function () {
    //     return News::published()->featured()->recent()->limit(5)->get();
    // });
    
    // $breakingNews = Cache::remember('breaking_news', 300, function () {
    //     return News::published()->breaking()->recent()->limit(3)->get();
    // });
    
    // $categories = Cache::remember('news_categories', 3600, function () {
    //     return NewsCategory::active()->ordered()->get();
    // });
    
    return view('news.index', compact('news', 'featuredNews', 'breakingNews', 'categories'));
}
    
    // Search news
    public function search(Request $request)
    {
        $query = $request->get('q');
        $category = $request->get('category');
        
        $results = News::published()->with(['categories', 'user'])
            ->where(function($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('content', 'like', "%{$query}%")
                  ->orWhere('excerpt', 'like', "%{$query}%");
            });
        
        if ($category) {
            $results->category($category);
        }
        
        $news = $results->recent()->paginate(12);
        
        return view('news.search', compact('news', 'query'));
    }
    
    // Trending news
    public function trending(Request $request)
    {
        $perPage = $request->get('per_page', 12);
        
        $news = News::published()->with(['categories', 'user'])
            ->trending()
            ->paginate($perPage);
        
        return view('news.trending', compact('news'));
    }
    
    // News by category
    public function category($slug)
    {
        $category = NewsCategory::where('slug', $slug)->firstOrFail();
        
        $news = News::published()->with(['categories', 'user'])
            ->category($slug)
            ->recent()
            ->paginate(12);
        
        return view('news.category', compact('news', 'category'));
    }
    
    // News by type
    public function type($type)
    {
        $validTypes = ['article', 'video', 'podcast', 'breaking'];
        if (!in_array($type, $validTypes)) {
            abort(404);
        }
        
        $news = News::published()->with(['categories', 'user'])
            ->type($type)
            ->recent()
            ->paginate(12);
        
        return view('news.type', compact('news', 'type'));
    }
    
    // News for specific team
    public function teamNews($id)
    {
        $team = Team::findOrFail($id);
        
        $news = News::published()->with(['categories', 'user'])
            ->whereHas('relatedTeams', function($q) use ($id) {
                $q->where('id', $id);
            })
            ->recent()
            ->paginate(12);
        
        return view('news.team', compact('news', 'team'));
    }
    
    // News for specific league
    public function leagueNews($id)
    {
        $league = League::findOrFail($id);
        
        $news = News::published()->with(['categories', 'user'])
            ->whereHas('relatedLeagues', function($q) use ($id) {
                $q->where('id', $id);
            })
            ->recent()
            ->paginate(12);
        
        return view('news.league', compact('news', 'league'));
    }
    
    // Single news article
    public function show($slug)
{
    $news = News::where('slug', $slug)
        ->with(['categories', 'user'])
        ->firstOrFail();
    
    // Check if published or user has access
    if ($news->status !== 'published' || $news->published_at > now()) {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(404);
        }
    }
    
    // Track view
    $news->incrementViewCount();
    
    // Store view in analytics (only if NewsView model exists)
    if (auth()->check() && class_exists(NewsView::class)) {
        try {
            $news->views()->create([
                'user_id' => auth()->id(),
                'session_id' => session()->getId(),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Exception $e) {
            // Ignore error if table doesn't exist
        }
    }
    
    // Get related news
    try {
        $relatedNews = Cache::remember("related_news_{$news->id}", 1800, function () use ($news) {
            return News::published()
                ->where('id', '!=', $news->id)
                ->where(function($query) use ($news) {
                    // Same categories
                    $categoryIds = $news->categories->pluck('id')->toArray();
                    if (!empty($categoryIds)) {
                        $query->whereHas('categories', function($q) use ($categoryIds) {
                            $q->whereIn('news_categories.id', $categoryIds);
                        });
                    }
                })
                ->limit(6)
                ->get();
        });
    } catch (\Exception $e) {
        $relatedNews = collect();
    }
    
    // Get comments if enabled
    $comments = $news->allow_comments ? 
        $news->comments()
            ->with(['user', 'replies.user'])
            ->whereNull('parent_id')
            ->orderBy('created_at', 'desc')
            ->paginate(20) : 
        null;
    
    return view('news.show', compact('news', 'relatedNews', 'comments'));
}
    
    // RSS Feed
    public function rss()
    {
        $news = News::published()
            ->with(['categories', 'user'])
            ->recent()
            ->limit(50)
            ->get();
        
        return response()->view('news.rss', compact('news'))
            ->header('Content-Type', 'application/xml');
    }
    
    // Store comment
    public function storeComment(Request $request, $id)
    {
        $news = News::findOrFail($id);
        
        if (!$news->allow_comments) {
            return response()->json(['error' => 'Comments are disabled for this article'], 403);
        }
        
        $request->validate([
            'content' => 'required|string|min:3|max:1000',
            'parent_id' => 'nullable|exists:comments,id',
        ]);
        
        $comment = $news->comments()->create([
            'user_id' => auth()->id(),
            'content' => $request->content,
            'parent_id' => $request->parent_id,
            'status' => 'approved', // Or use moderation system
        ]);
        
        // Increment comment count
        $news->increment('comment_count');
        
        return response()->json([
            'success' => true,
            'comment' => $comment->load('user'),
            'message' => 'Comment added successfully'
        ]);
    }
    
    // Like news
    public function like(Request $request, $id)
    {
        $news = News::findOrFail($id);
        $user = auth()->user();
        
        $like = $news->likes()->where('user_id', $user->id)->first();
        
        if ($like) {
            $like->delete();
            $news->decrementLikeCount();
            $liked = false;
        } else {
            $news->likes()->create(['user_id' => $user->id]);
            $news->incrementLikeCount();
            $liked = true;
        }
        
        return response()->json([
            'success' => true,
            'liked' => $liked,
            'like_count' => $news->like_count,
        ]);
    }
    
    // Share news
    public function share(Request $request, $id)
    {
        $news = News::findOrFail($id);
        
        $news->incrementShareCount();
        
        return response()->json([
            'success' => true,
            'share_count' => $news->share_count,
            'message' => 'Share recorded successfully'
        ]);
    }
    
    // API endpoints
    
    // Breaking news API
    public function breakingNews()
    {
        $breakingNews = News::published()
            ->breaking()
            ->recent()
            ->limit(10)
            ->get(['id', 'title', 'slug', 'excerpt', 'thumbnail', 'published_at']);
        
        return response()->json([
            'success' => true,
            'data' => $breakingNews
        ]);
    }
    
    // Latest news API
    public function latestNews(Request $request)
    {
        $limit = $request->get('limit', 20);
        $offset = $request->get('offset', 0);
        
        $news = News::published()
            ->with(['categories:id,name,slug'])
            ->recent()
            ->skip($offset)
            ->take($limit)
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $news,
            'total' => News::published()->count(),
            'limit' => $limit,
            'offset' => $offset
        ]);
    }
}