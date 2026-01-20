<?php

namespace App\Services\Webhook;

use App\Models\SportsEvent;
use App\Events\LiveScoreUpdated;

class ScoreWebhook
{
    public function handleWebhook($provider, $payload)
    {
        switch ($provider) {
            case 'sportsdataio':
                return $this->handleSportsDataIO($payload);
            case 'football_data':
                return $this->handleFootballData($payload);
            default:
                throw new \Exception("Unknown webhook provider: {$provider}");
        }
    }

    private function handleSportsDataIO($payload)
    {
        $event = SportsEvent::where('external_id', $payload['GameID'])->first();
        
        if ($event) {
            $event->update([
                'home_team_score' => $payload['HomeScore'],
                'away_team_score' => $payload['AwayScore'],
                'status' => $this->mapStatus($payload['Status']),
                'statistics' => json_encode($payload['Statistics'] ?? []),
            ]);

            // Broadcast real-time update
            broadcast(new LiveScoreUpdated($event));

            // Log the update
            \Log::info("Score updated via webhook", [
                'event_id' => $event->id,
                'score' => "{$payload['HomeScore']}-{$payload['AwayScore']}",
            ]);

            return $event;
        }

        return null;
    }

    private function mapStatus($status)
    {
        // Map webhook status to internal status
        $map = [
            'InProgress' => 'live',
            'Final' => 'finished',
            'Scheduled' => 'scheduled',
        ];

        return $map[$status] ?? 'unknown';
    }
}