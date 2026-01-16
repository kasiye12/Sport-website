<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Team extends Model
{
    use HasFactory;

    protected $fillable = [
        'name', 'short_name', 'logo', 'league_id', 'city', 'stadium', 'founded_year'
    ];

    public function league()
    {
        return $this->belongsTo(League::class);
    }

    public function homeEvents()
    {
        return $this->hasMany(SportsEvent::class, 'home_team_id');
    }

    public function awayEvents()
    {
        return $this->hasMany(SportsEvent::class, 'away_team_id');
    }

    public function players()
    {
        return $this->hasMany(Player::class);
    }

    public function allEvents()
    {
        return $this->homeEvents->merge($this->awayEvents);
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