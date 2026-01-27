<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Carbon\Carbon;

class SportsEvent extends Model
{
    use HasFactory;

    protected $table = 'sports_events';

    protected $fillable = [
        'external_id',
        'home_team_id',
        'away_team_id',
        'league_id',
        'event_date',
        'venue',
        'referee',
        'status',
        'match_minute',
        'match_period',
        'match_clock',
        'home_team_score',
        'home_team_halftime_score',
        'away_team_score',
        'away_team_halftime_score',
        'statistics',
        'match_events',
        'lineups',
        'match_stats',
        'broadcast_channel',
        'last_sync'
    ];

    protected $casts = [
        'event_date' => 'datetime',
        'statistics' => 'array',
        'match_events' => 'array',
        'lineups' => 'array',
        'match_stats' => 'array',
        'last_sync' => 'datetime',
        'home_team_score' => 'integer',
        'home_team_halftime_score' => 'integer',
        'away_team_score' => 'integer',
        'away_team_halftime_score' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    protected $appends = [
        'event_name',
        'full_event_name',
        'result',
        'halftime_result',
        'comment_count',
        'is_live',
        'is_finished',
        'is_upcoming',
        'is_postponed',
        'formatted_date',
        'score_display',
        'has_valid_scores',
        'has_halftime_scores',
        'match_status',
        'duration',
        'match_progress',
        'home_team_info',
        'away_team_info',
        'league_info',
        'match_timeline'
    ];

    // =============== RELATIONSHIPS ===============
    
    public function homeTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'home_team_id')->withDefault([
            'name' => 'Unknown Home Team',
            'short_name' => 'HOM',
            'logo' => null
        ]);
    }

    public function awayTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'away_team_id')->withDefault([
            'name' => 'Unknown Away Team',
            'short_name' => 'AWY',
            'logo' => null
        ]);
    }

    public function league(): BelongsTo
    {
        return $this->belongsTo(League::class)->withDefault([
            'name' => 'Unknown League',
            'short_name' => 'UNK',
            'logo' => null,
            'country' => 'Unknown'
        ]);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function homeTeamPlayers(): HasManyThrough
    {
        if (class_exists(Player::class)) {
            return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'home_team_id');
        }
        
        return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'home_team_id')
            ->whereRaw('1=0');
    }

    public function awayTeamPlayers(): HasManyThrough
    {
        if (class_exists(Player::class)) {
            return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'away_team_id');
        }
        
        return $this->hasManyThrough(Player::class, Team::class, 'id', 'team_id', 'away_team_id')
            ->whereRaw('1=0');
    }

    // =============== ACCESSORS ===============

    public function getEventNameAttribute(): string
    {
        return $this->homeTeam->short_name . ' vs ' . $this->awayTeam->short_name;
    }

    public function getFullEventNameAttribute(): string
    {
        return $this->homeTeam->name . ' vs ' . $this->awayTeam->name;
    }

    public function getResultAttribute(): string
    {
        if ($this->status === 'finished' || $this->status === 'live') {
            $home = $this->home_team_score ?? 0;
            $away = $this->away_team_score ?? 0;
            return "{$home} - {$away}";
        }
        return 'TBD';
    }

    public function getHalftimeResultAttribute(): ?string
    {
        if ($this->home_team_halftime_score !== null && $this->away_team_halftime_score !== null) {
            return "{$this->home_team_halftime_score} - {$this->away_team_halftime_score}";
        }
        
        // Try to extract from statistics
        $stats = $this->statistics;
        if (isset($stats['halfTime']['home'], $stats['halfTime']['away'])) {
            return "{$stats['halfTime']['home']} - {$stats['halfTime']['away']}";
        }
        
        return null;
    }

    public function getIsLiveAttribute(): bool
    {
        return in_array(strtolower($this->status), ['live', 'in_play', 'in_progress', 'l', 'inplay']);
    }

    public function getIsFinishedAttribute(): bool
    {
        return in_array(strtolower($this->status), ['finished', 'ft', 'completed', 'ended']);
    }

    public function getIsUpcomingAttribute(): bool
    {
        return $this->status === 'scheduled' && $this->event_date > now();
    }

    public function getIsPostponedAttribute(): bool
    {
        return in_array(strtolower($this->status), ['postponed', 'cancelled', 'suspended', 'abandoned']);
    }

    public function getFormattedDateAttribute(): string
    {
        if (!$this->event_date) {
            return 'Date not set';
        }
        
        return $this->event_date->format('D, M d, Y H:i');
    }

    public function getScoreDisplayAttribute(): string
    {
        if ($this->is_live || $this->is_finished) {
            $home = $this->home_team_score ?? '?';
            $away = $this->away_team_score ?? '?';
            
            if ($this->is_live && $this->match_minute) {
                return "{$home} - {$away} ({$this->match_minute})";
            }
            
            return "{$home} - {$away}";
        }
        
        return $this->event_date ? $this->event_date->format('H:i') : 'TBD';
    }

    public function getHasValidScoresAttribute(): bool
    {
        if (!$this->is_finished && !$this->is_live) {
            return false;
        }
        
        $home = $this->home_team_score;
        $away = $this->away_team_score;
        
        return is_numeric($home) && is_numeric($away);
    }

    public function getHasHalftimeScoresAttribute(): bool
    {
        return is_numeric($this->home_team_halftime_score) && 
               is_numeric($this->away_team_halftime_score);
    }

    public function getMatchStatusAttribute(): string
    {
        if ($this->is_live) {
            $minute = $this->match_minute ?: '';
            $period = $this->match_period ? " ({$this->match_period})" : '';
            return "Live{$period}: {$minute}";
        }
        
        if ($this->is_finished) {
            return 'Full Time';
        }
        
        if ($this->is_postponed) {
            return ucfirst($this->status);
        }
        
        if ($this->is_upcoming) {
            return 'Upcoming';
        }
        
        return ucfirst($this->status);
    }

    public function getDurationAttribute(): ?string
    {
        if (!$this->event_date) {
            return null;
        }
        
        if ($this->is_upcoming) {
            return $this->event_date->diffForHumans();
        }
        
        return $this->event_date->format('H:i');
    }

    public function getMatchProgressAttribute(): ?string
    {
        if ($this->is_live) {
            $parts = [];
            if ($this->match_minute) $parts[] = $this->match_minute;
            if ($this->match_period) $parts[] = $this->match_period;
            if ($this->match_clock) $parts[] = $this->match_clock;
            
            return implode(' · ', $parts) ?: 'Live';
        }
        
        return null;
    }

    public function getHomeTeamInfoAttribute(): array
    {
        return [
            'id' => $this->home_team_id,
            'name' => $this->homeTeam->name,
            'short_name' => $this->homeTeam->short_name,
            'logo' => $this->homeTeam->logo,
            'score' => $this->home_team_score,
            'halftime_score' => $this->home_team_halftime_score
        ];
    }

    public function getAwayTeamInfoAttribute(): array
    {
        return [
            'id' => $this->away_team_id,
            'name' => $this->awayTeam->name,
            'short_name' => $this->awayTeam->short_name,
            'logo' => $this->awayTeam->logo,
            'score' => $this->away_team_score,
            'halftime_score' => $this->away_team_halftime_score
        ];
    }

    public function getLeagueInfoAttribute(): array
    {
        return [
            'id' => $this->league_id,
            'name' => $this->league->name,
            'short_name' => $this->league->short_name,
            'logo' => $this->league->logo,
            'country' => $this->league->country
        ];
    }

    public function getMatchTimelineAttribute(): array
    {
        $events = $this->match_events ?? [];
        $timeline = [];
        
        if (is_array($events) && !empty($events)) {
            foreach ($events as $event) {
                if (isset($event['type'], $event['time'], $event['team'])) {
                    $timeline[] = [
                        'type' => $event['type'],
                        'time' => $event['time'],
                        'team' => $event['team'],
                        'player' => $event['player'] ?? null,
                        'assist' => $event['assist'] ?? null,
                        'detail' => $event['detail'] ?? null
                    ];
                }
            }
            
            // Sort by time
            usort($timeline, function($a, $b) {
                return $a['time'] <=> $b['time'];
            });
        }
        
        return $timeline;
    }

    public function getCommentCountAttribute(): int
    {
        try {
            return $this->comments()->count();
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getStatisticsAttribute($value): array
    {
        return $this->parseJsonField($value);
    }

    public function getMatchEventsAttribute($value): array
    {
        return $this->parseJsonField($value);
    }

    public function getLineupsAttribute($value): array
    {
        return $this->parseJsonField($value);
    }

    public function getMatchStatsAttribute($value): array
    {
        return $this->parseJsonField($value);
    }

    protected function parseJsonField($value): array
    {
        if (is_null($value) || $value === '' || $value === 'null' || $value === '"null"') {
            return [];
        }
        
        try {
            if (is_array($value)) {
                return $value;
            }
            
            if (is_string($value)) {
                // Clean up common issues
                $value = str_replace('"null"', 'null', $value);
                $value = str_replace('\'null\'', 'null', $value);
                $value = str_replace('""', '"', $value);
                $value = str_replace('\\', '', $value);
                
                $decoded = json_decode($value, true);
                return is_array($decoded) ? $decoded : [];
            }
        } catch (\Exception $e) {
            return [];
        }
        
        return [];
    }

    public function setStatisticsAttribute($value): void
    {
        $this->attributes['statistics'] = $this->encodeJsonField($value);
    }

    public function setMatchEventsAttribute($value): void
    {
        $this->attributes['match_events'] = $this->encodeJsonField($value);
    }

    public function setLineupsAttribute($value): void
    {
        $this->attributes['lineups'] = $this->encodeJsonField($value);
    }

    public function setMatchStatsAttribute($value): void
    {
        $this->attributes['match_stats'] = $this->encodeJsonField($value);
    }

    protected function encodeJsonField($value): ?string
    {
        if (is_null($value) || $value === '' || $value === 'null') {
            return null;
        }
        
        if (is_string($value)) {
            // Already JSON string
            if (json_decode($value) !== null) {
                return $value;
            }
            return null;
        }
        
        if (is_array($value)) {
            return json_encode($value);
        }
        
        return null;
    }

    // =============== METHODS ===============

    public function isLive(): bool
    {
        return $this->is_live;
    }

    public function isUpcoming(): bool
    {
        return $this->is_upcoming;
    }

    public function isCompleted(): bool
    {
        return $this->is_finished;
    }

    public function getWinningTeam(): ?Team
    {
        if (!$this->has_valid_scores) {
            return null;
        }

        if ($this->home_team_score > $this->away_team_score) {
            return $this->homeTeam;
        } elseif ($this->away_team_score > $this->home_team_score) {
            return $this->awayTeam;
        }

        return null; // Draw
    }

    public function isDraw(): bool
    {
        if (!$this->has_valid_scores) {
            return false;
        }

        return $this->home_team_score === $this->away_team_score;
    }

    public function getMatchDetails(): array
    {
        return [
            'id' => $this->id,
            'external_id' => $this->external_id,
            'home_team' => $this->home_team_info,
            'away_team' => $this->away_team_info,
            'league' => $this->league_info,
            'date' => $this->formatted_date,
            'venue' => $this->venue,
            'referee' => $this->referee,
            'status' => $this->status,
            'match_status' => $this->match_status,
            'match_progress' => $this->match_progress,
            'score' => $this->result,
            'halftime_score' => $this->halftime_result,
            'score_display' => $this->score_display,
            'is_live' => $this->is_live,
            'is_finished' => $this->is_finished,
            'is_upcoming' => $this->is_upcoming,
            'is_postponed' => $this->is_postponed,
            'match_minute' => $this->match_minute,
            'match_period' => $this->match_period,
            'match_clock' => $this->match_clock,
            'has_valid_scores' => $this->has_valid_scores,
            'has_halftime_scores' => $this->has_halftime_scores,
            'statistics' => $this->statistics,
            'match_events' => $this->match_events,
            'match_timeline' => $this->match_timeline,
            'lineups' => $this->lineups,
            'match_stats' => $this->match_stats,
            'broadcast_channel' => $this->broadcast_channel,
            'last_sync' => $this->last_sync ? $this->last_sync->format('Y-m-d H:i:s') : null,
            'created_at' => $this->created_at ? $this->created_at->format('Y-m-d H:i:s') : null,
            'updated_at' => $this->updated_at ? $this->updated_at->format('Y-m-d H:i:s') : null
        ];
    }

    public function updateStatus(string $status, array $data = []): bool
    {
        $updateData = ['status' => $status];
        
        // Handle scores
        if (isset($data['home_score'])) {
            $updateData['home_team_score'] = (int) $data['home_score'];
        }
        if (isset($data['away_score'])) {
            $updateData['away_team_score'] = (int) $data['away_score'];
        }
        if (isset($data['home_halftime_score'])) {
            $updateData['home_team_halftime_score'] = (int) $data['home_halftime_score'];
        }
        if (isset($data['away_halftime_score'])) {
            $updateData['away_team_halftime_score'] = (int) $data['away_halftime_score'];
        }
        
        // Handle match details
        if (isset($data['match_minute'])) {
            $updateData['match_minute'] = $data['match_minute'];
        }
        if (isset($data['match_period'])) {
            $updateData['match_period'] = $data['match_period'];
        }
        if (isset($data['match_clock'])) {
            $updateData['match_clock'] = $data['match_clock'];
        }
        if (isset($data['venue'])) {
            $updateData['venue'] = $data['venue'];
        }
        if (isset($data['referee'])) {
            $updateData['referee'] = $data['referee'];
        }
        
        // Handle JSON fields
        if (isset($data['statistics'])) {
            $updateData['statistics'] = $data['statistics'];
        }
        if (isset($data['match_events'])) {
            $updateData['match_events'] = $data['match_events'];
        }
        if (isset($data['lineups'])) {
            $updateData['lineups'] = $data['lineups'];
        }
        if (isset($data['match_stats'])) {
            $updateData['match_stats'] = $data['match_stats'];
        }
        
        $updateData['last_sync'] = now();
        
        return $this->update($updateData);
    }

    public function extractScoresFromStatistics(): bool
    {
        $stats = $this->statistics;
        
        if (empty($stats)) {
            return false;
        }
        
        $updated = false;
        
        // Extract full-time scores
        if (isset($stats['fullTime']['home'], $stats['fullTime']['away'])) {
            if ($this->home_team_score === null || $this->away_team_score === null) {
                $this->home_team_score = (int) $stats['fullTime']['home'];
                $this->away_team_score = (int) $stats['fullTime']['away'];
                $updated = true;
            }
        }
        
        // Extract half-time scores
        if (isset($stats['halfTime']['home'], $stats['halfTime']['away'])) {
            if ($this->home_team_halftime_score === null || $this->away_team_halftime_score === null) {
                $this->home_team_halftime_score = (int) $stats['halfTime']['home'];
                $this->away_team_halftime_score = (int) $stats['halfTime']['away'];
                $updated = true;
            }
        }
        
        if ($updated) {
            $this->save();
        }
        
        return $updated;
    }

    public function validateAndFix(): array
    {
        $issues = [];
        $fixes = [];
        
        // Check if status matches date
        if ($this->is_finished && $this->event_date && $this->event_date->isFuture()) {
            $issues[] = "Finished match has future date";
            $this->status = 'scheduled';
            $fixes[] = 'Fixed status from finished to scheduled';
        }
        
        // Check if scheduled match is in past
        if ($this->status === 'scheduled' && $this->event_date && $this->event_date->isPast()) {
            $issues[] = "Scheduled match is in past";
            $this->status = 'finished';
            $fixes[] = 'Fixed status from scheduled to finished';
        }
        
        // Check for finished/live matches without scores
        if (($this->is_finished || $this->is_live) && !$this->has_valid_scores) {
            $issues[] = "{$this->status} match has invalid scores";
            
            // Try to extract from statistics
            if ($this->extractScoresFromStatistics()) {
                $fixes[] = 'Extracted scores from statistics';
            } else {
                $this->home_team_score = 0;
                $this->away_team_score = 0;
                $fixes[] = 'Set default scores to 0-0';
            }
        }
        
        // Check for null venue
        if (is_null($this->venue) || $this->venue === 'null') {
            $issues[] = "Venue is null";
            $this->venue = 'REGULAR_SEASON';
            $fixes[] = 'Set default venue';
        }
        
        // Clean JSON fields
        foreach (['statistics', 'match_events', 'lineups', 'match_stats'] as $field) {
            $value = $this->$field;
            if (is_string($value) && ($value === 'null' || $value === '"null"')) {
                $issues[] = "{$field} is 'null' string";
                $this->$field = null;
                $fixes[] = "Fixed {$field} from string to null";
            }
        }
        
        if (!empty($fixes)) {
            $this->save();
        }
        
        return [
            'issues' => $issues,
            'fixes' => $fixes,
            'fixed' => !empty($fixes)
        ];
    }

    // =============== SCOPES ===============

    public function scopeLive($query)
    {
        return $query->whereIn('status', ['live', 'in_play', 'in_progress', 'LIVE', 'IN_PLAY']);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'scheduled')
                     ->where('event_date', '>=', now())
                     ->orderBy('event_date');
    }

    public function scopeRecent($query, $days = 7)
    {
        return $query->where('event_date', '>=', now()->subDays($days))
                     ->orderBy('event_date', 'desc');
    }

    public function scopeFinished($query)
    {
        return $query->whereIn('status', ['finished', 'ft', 'completed', 'FINISHED']);
    }

    public function scopePostponed($query)
    {
        return $query->whereIn('status', ['postponed', 'cancelled', 'suspended', 'abandoned']);
    }

    public function scopeForTeam($query, $teamId)
    {
        return $query->where(function($q) use ($teamId) {
            $q->where('home_team_id', $teamId)
              ->orWhere('away_team_id', $teamId);
        });
    }

    public function scopeForLeague($query, $leagueId)
    {
        return $query->where('league_id', $leagueId);
    }

    public function scopeToday($query)
    {
        return $query->whereDate('event_date', today());
    }

    public function scopeTomorrow($query)
    {
        return $query->whereDate('event_date', today()->addDay());
    }

    public function scopeThisWeek($query)
    {
        return $query->whereBetween('event_date', [now(), now()->addWeek()]);
    }

    public function scopeWithValidScores($query)
    {
        return $query->whereNotNull('home_team_score')
                     ->whereNotNull('away_team_score')
                     ->where('home_team_score', '>=', 0)
                     ->where('away_team_score', '>=', 0);
    }

    public function scopeWithHalftimeScores($query)
    {
        return $query->whereNotNull('home_team_halftime_score')
                     ->whereNotNull('away_team_halftime_score')
                     ->where('home_team_halftime_score', '>=', 0)
                     ->where('away_team_halftime_score', '>=', 0);
    }

    public function scopeWithMatchEvents($query)
    {
        return $query->whereNotNull('match_events')
                     ->where('match_events', '!=', '')
                     ->where('match_events', '!=', 'null')
                     ->where('match_events', '!=', '"null"');
    }

    public function scopeNeedsFix($query)
    {
        return $query->where(function($q) {
            // Finished matches without scores
            $q->whereIn('status', ['finished', 'ft', 'completed'])
              ->where(function($sq) {
                  $sq->whereNull('home_team_score')
                     ->orWhereNull('away_team_score')
                     ->orWhere('home_team_score', '<', 0)
                     ->orWhere('away_team_score', '<', 0);
              });
        })->orWhere(function($q) {
            // Live matches without minute
            $q->where('status', 'live')
              ->whereNull('match_minute');
        })->orWhere(function($q) {
            // Null venue
            $q->whereNull('venue')
              ->orWhere('venue', 'null');
        });
    }

    // =============== STATIC METHODS ===============

    public static function syncFromExternal(array $matchData): ?self
    {
        try {
            $externalId = $matchData['id'] ?? null;
            
            if (!$externalId) {
                return null;
            }
            
            // Find existing event
            $event = self::where('external_id', $externalId)->first();
            
            if (!$event) {
                $event = new self();
                $event->external_id = $externalId;
            }
            
            // Update event data
            $event->updateFromExternal($matchData);
            
            return $event;
        } catch (\Exception $e) {
            Log::error('Failed to sync event from external data', [
                'error' => $e->getMessage(),
                'match_data' => $matchData
            ]);
            return null;
        }
    }

    public function updateFromExternal(array $matchData): bool
    {
        try {
            $this->status = $this->mapExternalStatus($matchData['status'] ?? 'SCHEDULED');
            $this->event_date = Carbon::parse($matchData['utcDate'] ?? now())->toDateTimeString();
            $this->venue = $matchData['venue'] ?? ($matchData['stage'] ?? 'REGULAR_SEASON');
            $this->referee = $matchData['referees'][0]['name'] ?? null;
            
            // Parse match details
            $this->match_minute = $matchData['minute'] ?? null;
            $this->match_period = $matchData['period'] ?? null;
            
            // Parse scores
            $scores = $this->parseExternalScores($matchData);
            $this->home_team_score = $scores['home']['full'] ?? null;
            $this->away_team_score = $scores['away']['full'] ?? null;
            $this->home_team_halftime_score = $scores['home']['half'] ?? null;
            $this->away_team_halftime_score = $scores['away']['half'] ?? null;
            
            // Store detailed data
            $this->statistics = $matchData['score'] ?? [];
            $this->match_events = $matchData['events'] ?? [];
            $this->lineups = $matchData['lineups'] ?? [];
            $this->match_stats = $matchData['stats'] ?? [];
            
            // Additional metadata
            $this->match_clock = $matchData['clock'] ?? null;
            $this->broadcast_channel = 'Football Data API';
            $this->last_sync = now();
            
            return $this->save();
        } catch (\Exception $e) {
            Log::error('Failed to update event from external', [
                'error' => $e->getMessage(),
                'event_id' => $this->id,
                'match_data' => $matchData
            ]);
            return false;
        }
    }

    protected function mapExternalStatus(string $externalStatus): string
    {
        $status = strtoupper($externalStatus);
        
        return match ($status) {
            'LIVE', 'IN_PLAY', 'PAUSED' => 'live',
            'FINISHED', 'AWARDED', 'FT' => 'finished',
            'POSTPONED', 'CANCELLED', 'SUSPENDED', 'ABANDONED' => 'postponed',
            default => 'scheduled',
        };
    }

    protected function parseExternalScores(array $matchData): array
    {
        $score = $matchData['score'] ?? [];
        $scores = [
            'home' => ['full' => null, 'half' => null],
            'away' => ['full' => null, 'half' => null]
        ];
        
        // Parse full-time scores
        if (isset($score['fullTime']['home'], $score['fullTime']['away'])) {
            $scores['home']['full'] = (int) $score['fullTime']['home'];
            $scores['away']['full'] = (int) $score['fullTime']['away'];
        }
        
        // Parse half-time scores
        if (isset($score['halfTime']['home'], $score['halfTime']['away'])) {
            $scores['home']['half'] = (int) $score['halfTime']['home'];
            $scores['away']['half'] = (int) $score['halfTime']['away'];
        }
        
        // Parse extra-time scores
        if (isset($score['extraTime']['home'], $score['extraTime']['away'])) {
            // If extra time exists, add to full time
            $scores['home']['full'] = ($scores['home']['full'] ?? 0) + (int) $score['extraTime']['home'];
            $scores['away']['full'] = ($scores['away']['full'] ?? 0) + (int) $score['extraTime']['away'];
        }
        
        return $scores;
    }

    // =============== QUERY HELPERS ===============

    public function getGoals(): array
    {
        $events = $this->match_events;
        $goals = [];
        
        if (!empty($events)) {
            foreach ($events as $event) {
                if ($event['type'] === 'GOAL') {
                    $goals[] = [
                        'time' => $event['time'],
                        'team' => $event['team'],
                        'player' => $event['player'],
                        'assist' => $event['assist'] ?? null,
                        'type' => $event['detail'] ?? 'Normal'
                    ];
                }
            }
        }
        
        return $goals;
    }

    public function getCards(): array
    {
        $events = $this->match_events;
        $cards = [];
        
        if (!empty($events)) {
            foreach ($events as $event) {
                if ($event['type'] === 'CARD') {
                    $cards[] = [
                        'time' => $event['time'],
                        'team' => $event['team'],
                        'player' => $event['player'],
                        'card' => $event['detail'] ?? 'Yellow'
                    ];
                }
            }
        }
        
        return $cards;
    }

    public function getSubstitutions(): array
    {
        $events = $this->match_events;
        $subs = [];
        
        if (!empty($events)) {
            foreach ($events as $event) {
                if ($event['type'] === 'SUBSTITUTION') {
                    $subs[] = [
                        'time' => $event['time'],
                        'team' => $event['team'],
                        'player_in' => $event['player'],
                        'player_out' => $event['assist'] ?? null
                    ];
                }
            }
        }
        
        return $subs;
    }

    public function getMatchStatsSummary(): array
    {
        $stats = $this->match_stats;
        $summary = [];
        
        if (!empty($stats)) {
            $summary = [
                'possession' => $stats['possession'] ?? ['home' => 50, 'away' => 50],
                'shots' => $stats['shots'] ?? ['home' => 0, 'away' => 0],
                'shots_on_target' => $stats['shots_on_target'] ?? ['home' => 0, 'away' => 0],
                'corners' => $stats['corners'] ?? ['home' => 0, 'away' => 0],
                'fouls' => $stats['fouls'] ?? ['home' => 0, 'away' => 0],
                'offsides' => $stats['offsides'] ?? ['home' => 0, 'away' => 0],
                'yellow_cards' => $stats['yellow_cards'] ?? ['home' => 0, 'away' => 0],
                'red_cards' => $stats['red_cards'] ?? ['home' => 0, 'away' => 0],
                'saves' => $stats['saves'] ?? ['home' => 0, 'away' => 0],
                'passes' => $stats['passes'] ?? ['home' => 0, 'away' => 0],
                'pass_accuracy' => $stats['pass_accuracy'] ?? ['home' => 0, 'away' => 0]
            ];
        }
        
        return $summary;
    }
}