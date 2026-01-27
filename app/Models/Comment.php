<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'content',
        'parent_id',
        'likes_count',
        'is_approved',
        'is_pinned',
        'is_edited',
        'mentions',
        'commentable_id',
        'commentable_type',
        'liked_by' // For simple like system
    ];

    protected $casts = [
        'is_approved' => 'boolean',
        'is_pinned' => 'boolean',
        'is_edited' => 'boolean',
        'mentions' => 'array',
        'liked_by' => 'array', // Array of user IDs who liked
        'created_at' => 'datetime:d M Y, h:i A',
        'updated_at' => 'datetime'
    ];

    protected $appends = [
        'time_ago',
        'reply_count'
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function commentable()
    {
        return $this->morphTo();
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id')->with('user', 'replies.user');
    }

    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    // Simple like system - no separate table needed
    public function isLikedBy(User $user = null)
    {
        if (!$user) {
            return false;
        }
        
        $likedBy = $this->liked_by ?? [];
        return in_array($user->id, $likedBy);
    }

    public function toggleLike(User $user)
    {
        $likedBy = $this->liked_by ?? [];
        
        if (in_array($user->id, $likedBy)) {
            // Unlike - remove user id
            $likedBy = array_diff($likedBy, [$user->id]);
            $this->decrement('likes_count');
            $liked = false;
        } else {
            // Like - add user id
            $likedBy[] = $user->id;
            $this->increment('likes_count');
            $liked = true;
        }
        
        $this->liked_by = array_values(array_unique($likedBy));
        $this->save();
        
        return $liked;
    }

    // Scopes
    public function scopeTopLevel($query)
    {
        return $query->whereNull('parent_id');
    }

    public function scopePinned($query)
    {
        return $query->where('is_pinned', true);
    }

    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    public function scopePopular($query)
    {
        return $query->orderBy('likes_count', 'desc');
    }

    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    // Accessors
    public function getTimeAgoAttribute()
    {
        return $this->created_at->diffForHumans();
    }

    public function getReplyCountAttribute()
    {
        return $this->replies()->count();
    }

    public function getMentionedUsersAttribute()
    {
        if (!$this->mentions || !is_array($this->mentions)) {
            return collect();
        }
        
        return User::whereIn('id', $this->mentions)->get();
    }

    // Check if user can edit/delete
    public function canEdit(User $user = null)
    {
        if (!$user) return false;
        
        return $user->id === $this->user_id || 
               ($user->is_admin ?? false) || 
               ($user->is_moderator ?? false);
    }

    // Format content with mentions
    public function getFormattedContentAttribute()
    {
        $content = htmlspecialchars($this->content);
        
        if ($this->mentions && is_array($this->mentions)) {
            $users = User::whereIn('id', $this->mentions)->get();
            foreach ($users as $user) {
                $mention = '@' . $user->username ?? $user->name;
                $link = '<a href="' . route('profile.show', $user->id) . '" class="text-blue-600 hover:underline">' . $mention . '</a>';
                $content = str_replace($mention, $link, $content);
            }
        }
        
        return nl2br($content);
    }
}