<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\News;
use App\Models\NewsCategory;
use App\Models\Team;
use App\Models\League;
use App\Models\Player;
use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    public function __construct()
    {
        $this->middleware('admin');
    }
    
    public function index(Request $request)
    {
        $query = News::with(['categories', 'user']);
        
        // Filters
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }
        
        $news = $query->latest()->paginate(20);
        
        $statuses = ['draft', 'published', 'archived'];
        $types = ['article', 'video', 'podcast', 'breaking'];
        
        return view('admin.news.index', compact('news', 'statuses', 'types'));
    }
    
    public function create()
{
    $categories = NewsCategory::active()->ordered()->get();
    $teams = Team::active()->with('league')->get();
    $leagues = League::active()->get();
    $players = Player::active()->with('team')->get();
    
    return view('admin.news.create', compact('categories', 'teams', 'leagues', 'players'));
}


    
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'image' => 'nullable|image|max:2048',
            'thumbnail' => 'nullable|image|max:1024',
            'source' => 'nullable|string|max:100',
            'source_url' => 'nullable|url',
            'author' => 'nullable|string|max:100',
            'type' => 'required|in:article,video,podcast,breaking',
            'status' => 'required|in:draft,published,archived',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
            'allow_comments' => 'boolean',
            'published_at' => 'nullable|date',
            'categories' => 'nullable|array',
            'categories.*' => 'exists:news_categories,id',
            'related_teams' => 'nullable|array',
            'related_teams.*' => 'exists:teams,id',
            'related_leagues' => 'nullable|array',
            'related_leagues.*' => 'exists:leagues,id',
            'related_players' => 'nullable|array',
            'related_players.*' => 'exists:players,id',
            'tags' => 'nullable|string',
        ]);
        
        // Handle image upload
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('news/images', 'public');
        }
        
        $thumbnailPath = null;
        if ($request->hasFile('thumbnail')) {
            $thumbnailPath = $request->file('thumbnail')->store('news/thumbnails', 'public');
        }
        
        // Parse tags
        $tags = [];
        if ($request->filled('tags')) {
            $tags = array_map('trim', explode(',', $request->tags));
        }
        
        // Create news
        $news = News::create([
            'title' => $request->title,
            'slug' => Str::slug($request->title) . '-' . Str::random(6),
            'excerpt' => $request->excerpt,
            'content' => $request->content,
            'image' => $imagePath,
            'thumbnail' => $thumbnailPath,
            'source' => $request->source,
            'source_url' => $request->source_url,
            'author' => $request->author,
            'user_id' => auth()->id(),
            'type' => $request->type,
            'status' => $request->status,
            'is_featured' => $request->boolean('is_featured'),
            'is_breaking' => $request->boolean('is_breaking'),
            'allow_comments' => $request->boolean('allow_comments'),
            'published_at' => $request->published_at ?? ($request->status === 'published' ? now() : null),
            'tags' => $tags,
        ]);
        
        // Attach categories
        if ($request->has('categories')) {
            $news->categories()->attach($request->categories);
        }
        
        // Attach related teams
        if ($request->has('related_teams')) {
            foreach ($request->related_teams as $teamId) {
                $news->relatedTeams()->attach($teamId, ['relation_type' => 'tagged']);
            }
        }
        
        // Attach related leagues
        if ($request->has('related_leagues')) {
            foreach ($request->related_leagues as $leagueId) {
                $news->relatedLeagues()->attach($leagueId, ['relation_type' => 'tagged']);
            }
        }
        
        // Attach related players
        if ($request->has('related_players')) {
            foreach ($request->related_players as $playerId) {
                $news->relatedPlayers()->attach($playerId, ['relation_type' => 'tagged']);
            }
        }
        
        return redirect()->route('admin.news.index')
            ->with('success', 'News article created successfully');
    }
    
    public function edit($id)
{
    $news = News::with('categories')->findOrFail($id);
    $categories = NewsCategory::active()->ordered()->get();
    $teams = Team::active()->with('league')->get();
    $leagues = League::active()->get();
    $players = Player::active()->with('team')->get();
    
    return view('admin.news.edit', compact('news', 'categories', 'teams', 'leagues', 'players'));
}
    
    public function update(Request $request, $id)
    {
        $news = News::findOrFail($id);
        
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'image' => 'nullable|image|max:2048',
            'thumbnail' => 'nullable|image|max:1024',
            'source' => 'nullable|string|max:100',
            'source_url' => 'nullable|url',
            'author' => 'nullable|string|max:100',
            'type' => 'required|in:article,video,podcast,breaking',
            'status' => 'required|in:draft,published,archived',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
            'allow_comments' => 'boolean',
            'published_at' => 'nullable|date',
            'categories' => 'nullable|array',
            'categories.*' => 'exists:news_categories,id',
            'related_teams' => 'nullable|array',
            'related_teams.*' => 'exists:teams,id',
            'related_leagues' => 'nullable|array',
            'related_leagues.*' => 'exists:leagues,id',
            'related_players' => 'nullable|array',
            'related_players.*' => 'exists:players,id',
            'tags' => 'nullable|string',
        ]);
        
        // Handle image upload
        if ($request->hasFile('image')) {
            // Delete old image
            if ($news->image) {
                Storage::disk('public')->delete($news->image);
            }
            $imagePath = $request->file('image')->store('news/images', 'public');
            $news->image = $imagePath;
        }
        
        if ($request->hasFile('thumbnail')) {
            // Delete old thumbnail
            if ($news->thumbnail) {
                Storage::disk('public')->delete($news->thumbnail);
            }
            $thumbnailPath = $request->file('thumbnail')->store('news/thumbnails', 'public');
            $news->thumbnail = $thumbnailPath;
        }
        
        // Parse tags
        $tags = [];
        if ($request->filled('tags')) {
            $tags = array_map('trim', explode(',', $request->tags));
        }
        
        // Update news
        $news->update([
            'title' => $request->title,
            'excerpt' => $request->excerpt,
            'content' => $request->content,
            'source' => $request->source,
            'source_url' => $request->source_url,
            'author' => $request->author,
            'type' => $request->type,
            'status' => $request->status,
            'is_featured' => $request->boolean('is_featured'),
            'is_breaking' => $request->boolean('is_breaking'),
            'allow_comments' => $request->boolean('allow_comments'),
            'published_at' => $request->published_at ?? ($request->status === 'published' && !$news->published_at ? now() : $news->published_at),
            'tags' => $tags,
        ]);
        
        // Sync categories
        $news->categories()->sync($request->categories ?? []);
        
        // Sync related teams
        $news->relatedTeams()->sync(
            collect($request->related_teams ?? [])->mapWithKeys(function ($id) {
                return [$id => ['relation_type' => 'tagged']];
            })->toArray()
        );
        
        // Sync related leagues
        $news->relatedLeagues()->sync(
            collect($request->related_leagues ?? [])->mapWithKeys(function ($id) {
                return [$id => ['relation_type' => 'tagged']];
            })->toArray()
        );
        
        // Sync related players
        $news->relatedPlayers()->sync(
            collect($request->related_players ?? [])->mapWithKeys(function ($id) {
                return [$id => ['relation_type' => 'tagged']];
            })->toArray()
        );
        
        return redirect()->route('admin.news.index')
            ->with('success', 'News article updated successfully');
    }
    
    public function destroy($id)
    {
        $news = News::findOrFail($id);
        
        // Delete images
        if ($news->image) {
            Storage::disk('public')->delete($news->image);
        }
        if ($news->thumbnail) {
            Storage::disk('public')->delete($news->thumbnail);
        }
        
        $news->delete();
        
        return redirect()->route('admin.news.index')
            ->with('success', 'News article deleted successfully');
    }
    
    // Comments management
    public function comments()
    {
        $comments = Comment::where('commentable_type', News::class)
            ->with(['commentable', 'user'])
            ->latest()
            ->paginate(20);
        
        return view('admin.news.comments', compact('comments'));
    }
    
    public function approveComment($id)
    {
        $comment = Comment::findOrFail($id);
        $comment->update(['status' => 'approved']);
        
        return back()->with('success', 'Comment approved successfully');
    }
    
    public function rejectComment($id)
    {
        $comment = Comment::findOrFail($id);
        $comment->update(['status' => 'rejected']);
        
        return back()->with('success', 'Comment rejected successfully');
    }
    
    public function featureComment($id)
    {
        $comment = Comment::findOrFail($id);
        $comment->update(['is_featured' => true]);
        
        return back()->with('success', 'Comment featured successfully');
    }
    
    public function unfeatureComment($id)
    {
        $comment = Comment::findOrFail($id);
        $comment->update(['is_featured' => false]);
        
        return back()->with('success', 'Comment unfeatured successfully');
    }
    
    public function deleteComment($id)
    {
        $comment = Comment::findOrFail($id);
        
        // Decrement comment count on news
        if ($comment->commentable_type === News::class) {
            $comment->commentable()->decrement('comment_count');
        }
        
        $comment->delete();
        
        return back()->with('success', 'Comment deleted successfully');
    }
}