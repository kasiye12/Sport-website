<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class SportsEvent extends Model
{
    use HasFactory;

    protected $table = 'sports_events';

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
        'broadcast_channel',
        'match_minute',
        'external_id',
        'last_sync'
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'statistics' => 'array',
        'last_sync' => 'datetime'
    ];

    protected $appends = [
        'event_name',
        'result',
        'comment_count'
    ];

    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id');
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id');
    }

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class);
    }

    public function getEventNameAttribute(): string
    {
        if ($this->homeTeam && $this->awayTeam) {
            return $this->homeTeam->short_name . ' vs ' . $this->awayTeam->short_name;
        }
        
        // Fallback if teams are not loaded
        $homeTeam = Team::find($this->home_team_id);
        $awayTeam = Team::find($this->away_team_id);
        
        if ($homeTeam && $awayTeam) {
            return $homeTeam->short_name . ' vs ' . $awayTeam->short_name;
        }
        
        return 'Match Details Not Available';
    }

    public function getFullEventNameAttribute(): string
    {
        if ($this->homeTeam && $this->awayTeam) {
            return $this->homeTeam->name . ' vs ' . $this->awayTeam->name;
        }
        return 'Match';
    }

    public function getResultAttribute(): string
    {
        if ($this->status === 'finished' || $this->status === 'live') {
            return ($this->home_team_score ?? 0) . ' - ' . ($this->away_team_score ?? 0);
        }
        return 'TBD';
    }

    public function isLive(): bool
    {
        return in_array($this->status, ['live', 'in_play', 'in_progress', 'LIVE', 'IN_PLAY']);
    }

    public function isUpcoming(): bool
    {
        return $this->status === 'scheduled' && $this->event_date > now();
    }

    public function isCompleted(): bool
    {
        return $this->status === 'finished';
    }

    // Add this relationship for comments with null-safe check
    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    // Helper method to get comment count with error handling
    public function getCommentCountAttribute(): int
    {
        try {
            return $this->comments()->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    // Add relationship for players through teams - only if Player model exists
    public function homeTeamPlayers(): HasManyThrough
    {
        if (class_exists(Player::class)) {
            return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'home_team_id');
        }
        
        // Return empty relationship if Player model doesn't exist
        return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'home_team_id')
            ->whereRaw('1=0'); // Force empty result
    }

    public function awayTeamPlayers(): HasManyThrough
    {
        if (class_exists(Player::class)) {
            return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'away_team_id');
        }
        
        return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'away_team_id')
            ->whereRaw('1=0');
    }

    // Add scope for live events
    public function scopeLive($query)
    {
        return $query->where('status', 'live');
    }

    // Add scope for upcoming events
    public function scopeUpcoming($query)
    {
        return $query->where('status', 'scheduled')
                     ->where('event_date', '>=', now());
    }

    // Add scope for recent events
    public function scopeRecent($query, $days = 7)
    {
        return $query->where('event_date', '>=', now()->subDays($days))
                     ->orderBy('event_date', 'desc');
    }

    // Add scope for events involving a specific team
    public function scopeForTeam($query, $teamId)
    {
        return $query->where(function($q) use ($teamId) {
            $q->where('home_team_id', $teamId)
              ->orWhere('away_team_id', $teamId);
        });
    }

    // Add method to get winning team
    public function getWinningTeam()
    {
        if (!$this->home_team_score || !$this->away_team_score) {
            return null;
        }

        if ($this->home_team_score > $this->away_team_score) {
            return $this->homeTeam;
        } elseif ($this->away_team_score > $this->home_team_score) {
            return $this->awayTeam;
        }

        return null; // Draw
    }

    // Add method to check if event is a draw
    public function isDraw(): bool
    {
        if (!$this->home_team_score || !$this->away_team_score) {
            return false;
        }

        return $this->home_team_score === $this->away_team_score;
    }

    // Add method to get match details
    public function getMatchDetails(): array
    {
        return [
            'id' => $this->id,
            'home_team' => $this->homeTeam ? $this->homeTeam->name : 'Unknown',
            'away_team' => $this->awayTeam ? $this->awayTeam->name : 'Unknown',
            'league' => $this->league ? $this->league->name : 'Unknown',
            'date' => $this->event_date ? $this->event_date->format('Y-m-d H:i') : 'N/A',
            'status' => $this->status,
            'score' => $this->result,
            'venue' => $this->venue,
            'is_live' => $this->isLive(),
            'match_minute' => $this->match_minute,
        ];
    }

    // Add method to update match status safely
    public function updateStatus(string $status, array $scores = []): bool
    {
        $updateData = ['status' => $status];
        
        if (!empty($scores)) {
            if (isset($scores['home'])) {
                $updateData['home_team_score'] = $scores['home'];
            }
            if (isset($scores['away'])) {
                $updateData['away_team_score'] = $scores['away'];
            }
        }
        
        $updateData['last_sync'] = now();
        
        return $this->update($updateData);
    }
}