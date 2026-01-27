<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Carbon\Carbon;

class News extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'image',
        'thumbnail',
        'source',
        'source_url',
        'author',
        'user_id',
        'type',
        'status',
        'is_featured',
        'is_breaking',
        'allow_comments',
        'view_count',
        'like_count',
        'share_count',
        'comment_count',
        'tags',
        'metadata',
        'published_at',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'is_breaking' => 'boolean',
        'allow_comments' => 'boolean',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'share_count' => 'integer',
        'comment_count' => 'integer',
        'tags' => 'array',
        'metadata' => 'array',
        'published_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function categories()
    {
        return $this->belongsToMany(NewsCategory::class, 'news_news_category');
    }

    // Comment out or fix these relationships if models don't exist yet
    /*
    public function relatedTeams()
    {
        return $this->morphedByMany(Team::class, 'related', 'news_related');
    }

    public function relatedLeagues()
    {
        return $this->morphedByMany(League::class, 'related', 'news_related');
    }

    public function relatedPlayers()
    {
        return $this->morphedByMany(Player::class, 'related', 'news_related');
    }

    public function relatedEvents()
    {
        return $this->morphedByMany(SportsEvent::class, 'related', 'news_related');
    }

    public function likes()
    {
        return $this->hasMany(NewsLike::class);
    }

    public function views()
    {
        return $this->hasMany(NewsView::class);
    }
    */

    // For now, use empty relationships or comment them out
    public function likes()
    {
        // Return empty relationship if model doesn't exist
        try {
            return $this->hasMany(NewsLike::class);
        } catch (\Exception $e) {
            // Return empty collection
            return $this->hasMany(\App\Models\NewsLike::class)->where('id', 0);
        }
    }

    public function views()
    {
        // Return empty relationship if model doesn't exist
        try {
            return $this->hasMany(NewsView::class);
        } catch (\Exception $e) {
            // Return empty collection
            return $this->hasMany(\App\Models\NewsView::class)->where('id', 0);
        }
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    // Scopes
    public function scopePublished($query)
    {
        return $query->where('status', 'published')
                    ->where('published_at', '<=', now());
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeBreaking($query)
    {
        return $query->where('is_breaking', true);

    }

    public function scopeType($query, $type)
    {
        return $query->where('type', $type);
    }

    public function scopeCategory($query, $categorySlug)
    {
        return $query->whereHas('categories', function ($q) use ($categorySlug) {
            $q->where('slug', $categorySlug);
        });
    }

    public function scopeTrending($query)
    {
        return $query->orderBy('view_count', 'desc')
                    ->orderBy('like_count', 'desc')
                    ->orderBy('published_at', 'desc');
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('published_at', 'desc');
    }

    // Methods
    public function generateExcerpt($length = 150)
    {
        $content = strip_tags($this->content);
        if (strlen($content) > $length) {
            $content = substr($content, 0, $length) . '...';
        }
        return $content;
    }

    public function incrementViewCount()
    {
        $this->increment('view_count');
    }

    public function incrementLikeCount()
    {
        $this->increment('like_count');
    }

    public function decrementLikeCount()
    {
        $this->decrement('like_count');
    }

    public function incrementShareCount()
    {
        $this->increment('share_count');
    }

    public function isLikedBy(User $user = null)
    {
        if (!$user) {
            return false;
        }
        
        // Check if NewsLike model exists
        if (class_exists(NewsLike::class)) {
            return $this->likes()->where('user_id', $user->id)->exists();
        }
        
        return false;
    }

    public function getReadingTime()
    {
        $wordCount = str_word_count(strip_tags($this->content));
        $minutes = ceil($wordCount / 200);
        return max(1, $minutes);
    }

    public function getPublishedDateFormatted()
    {
        if (!$this->published_at) {
            return 'No date';
        }
        return Carbon::parse($this->published_at)->format('M d, Y');
    }

    public function getPublishedDateRelative()
    {
        if (!$this->published_at) {
            return 'Unknown date';
        }
        return Carbon::parse($this->published_at)->diffForHumans();
    }
}