<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class League extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'slug', 'sport_type', 'logo', 'country', 'is_active'
    ];

    public function teams()
    {
        return $this->hasMany(Team::class);
    }

    public function sportsEvents()
    {
        return $this->hasMany(SportsEvent::class);
    }

    // Add this relationship for comments
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function getCommentCountAttribute()
    {
        return $this->comments()->count();
    }
}