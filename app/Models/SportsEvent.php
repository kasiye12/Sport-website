<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class SportsEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'home_team_id',
        'away_team_id',
        'league_id',
        'event_date',
        'venue',
        'status',
        'home_team_score',
        'away_team_score',
        'statistics',
        'broadcast_channel'
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'statistics' => 'array'
    ];

    public function homeTeam()
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam()
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function league()
    {
        return $this->belongsTo(League::class);
    }

    public function getEventNameAttribute()
    {
        return $this->homeTeam->short_name . ' vs ' . $this->awayTeam->short_name;
    }

    public function getResultAttribute()
    {
        if ($this->status === 'finished') {
            return $this->home_team_score . ' - ' . $this->away_team_score;
        }
        return 'TBD';
    }

    // Add this relationship for comments
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    // Helper method to get comment count
    public function getCommentCountAttribute()
    {
        return $this->comments()->count();
    }

    // Add relationship for players through teams
    public function homeTeamPlayers()
    {
        return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'home_team_id');
    }

    public function awayTeamPlayers()
    {
        return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'away_team_id');
    }
}