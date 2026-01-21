<?php

namespace App\Events;

use App\Models\SportsEvent;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MatchUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $match;
    
    public function __construct(SportsEvent $match)
    {
        $this->match = $match;
    }
    
    public function broadcastOn(): Channel
    {
        return new Channel('matches');
    }
    
    public function broadcastAs(): string
    {
        return 'match.updated';
    }
    
    public function broadcastWith(): array
    {
        return [
            'id' => $this->match->id,
            'home_team' => $this->match->homeTeam->name,
            'away_team' => $this->match->awayTeam->name,
            'home_score' => $this->match->home_team_score,
            'away_score' => $this->match->away_team_score,
            'status' => $this->match->status,
            'minute' => $this->match->match_minute,
            'event_date' => $this->match->event_date,
        ];
    }
}