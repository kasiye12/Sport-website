<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LiveScoreUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $sportsEvent;

    public function __construct($sportsEvent)
    {
        $this->sportsEvent = $sportsEvent;
    }

    public function broadcastOn()
    {
        return new Channel('live-scores');
    }

    public function broadcastAs()
    {
        return 'score.updated';
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->sportsEvent->id,
            'home_team' => $this->sportsEvent->homeTeam->name,
            'away_team' => $this->sportsEvent->awayTeam->name,
            'home_score' => $this->sportsEvent->home_team_score,
            'away_score' => $this->sportsEvent->away_team_score,
            'status' => $this->sportsEvent->status,
            'time' => now()->toDateTimeString(),
        ];
    }
}