<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Category;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $query = News::with(['category'])
            ->where('published_at', '<=', now())
            ->orderBy('published_at', 'desc');
        
        // Filter by category
        if ($request->has('category')) {
            $query->where('category_id', $request->category);
        }
        
        // Filter by author
        if ($request->has('author')) {
            $query->where('author', 'like', '%' . $request->author . '%');
        }
        
        $news = $query->paginate(12);
        $categories = Category::all();
        $featuredNews = News::where('is_featured', true)
            ->where('published_at', '<=', now())
            ->orderBy('published_at', 'desc')
            ->limit(5)
            ->get();
        
        return view('news.index', compact('news', 'categories', 'featuredNews'));
    }
    
    public function show($id)
    {
        $news = News::with(['category'])
            ->findOrFail($id);
        
        // Increment view count
        $news->increment('views');
        
        // Get related news (same category)
        $relatedNews = News::where('category_id', $news->category_id)
            ->where('id', '!=', $news->id)
            ->where('published_at', '<=', now())
            ->orderBy('published_at', 'desc')
            ->limit(4)
            ->get();
        
        return view('news.show', compact('news', 'relatedNews'));
    }
    
    public function showBySlug($slug)
    {
        $news = News::with(['category'])
            ->where('slug', $slug)
            ->firstOrFail();
        
        return $this->show($news->id);
    }
    
    public function byCategory($category)
    {
        $category = Category::where('slug', $category)
            ->orWhere('id', $category)
            ->firstOrFail();
        
        $news = News::where('category_id', $category->id)
            ->where('published_at', '<=', now())
            ->orderBy('published_at', 'desc')
            ->paginate(12);
        
        $featuredNews = News::where('category_id', $category->id)
            ->where('is_featured', true)
            ->where('published_at', '<=', now())
            ->orderBy('published_at', 'desc')
            ->limit(3)
            ->get();
        
        return view('news.category', compact('news', 'category', 'featuredNews'));
    }
}