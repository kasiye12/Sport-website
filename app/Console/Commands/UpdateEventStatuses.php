<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\SportsEvent;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class UpdateEventStatuses extends Command
{
    protected $signature = 'events:update-statuses';
    protected $description = 'Automatically update event statuses based on date/time';

    public function handle()
    {
        $now = Carbon::now();
        $updatedCount = 0;
        
        $this->info("Starting event status update at {$now->format('Y-m-d H:i:s')}");
        Log::info('Starting automatic event status update');
        
        // 1. Mark finished events (events that ended more than 2 hours ago)
        $finishedEvents = SportsEvent::whereIn('status', ['scheduled', 'live'])
            ->where('event_date', '<', $now->subHours(2))
            ->get();
            
        foreach ($finishedEvents as $event) {
            $oldStatus = $event->status;
            $event->status = 'finished';
            $event->save();
            $updatedCount++;
            
            $this->info("Event {$event->id}: {$oldStatus} → finished (event date: {$event->event_date})");
            Log::info("Auto-updated event {$event->id} from {$oldStatus} to finished", [
                'event_id' => $event->id,
                'old_status' => $oldStatus,
                'event_date' => $event->event_date,
            ]);
        }
        
        // 2. Mark live events (events that started within last 2 hours and should be live)
        $liveEvents = SportsEvent::where('status', 'scheduled')
            ->where('event_date', '>=', $now->subHours(2))
            ->where('event_date', '<=', $now)
            ->get();
            
        foreach ($liveEvents as $event) {
            $event->status = 'live';
            $event->save();
            $updatedCount++;
            
            $this->info("Event {$event->id}: scheduled → live (event date: {$event->event_date})");
            Log::info("Auto-updated event {$event->id} from scheduled to live", [
                'event_id' => $event->id,
                'event_date' => $event->event_date,
            ]);
        }
        
        // 3. Also check for live events that are too old and should be finished
        $veryOldLiveEvents = SportsEvent::where('status', 'live')
            ->where('event_date', '<', $now->subHours(3)) // More than 3 hours old
            ->get();
            
        foreach ($veryOldLiveEvents as $event) {
            $event->status = 'finished';
            $event->save();
            $updatedCount++;
            
            $this->warn("Event {$event->id}: live → finished (very old, event date: {$event->event_date})");
            Log::warning("Auto-updated very old live event {$event->id} to finished", [
                'event_id' => $event->id,
                'event_date' => $event->event_date,
            ]);
        }
        
        $this->info("Completed: Updated {$updatedCount} event statuses");
        Log::info("Completed automatic event status update: {$updatedCount} events updated");
        
        // Also clean up any events with invalid status
        $invalidStatusEvents = SportsEvent::whereNotIn('status', ['scheduled', 'live', 'finished', 'postponed', 'cancelled'])
            ->get();
            
        if ($invalidStatusEvents->count() > 0) {
            $this->warn("Found {$invalidStatusEvents->count()} events with invalid status");
            Log::warning("Found events with invalid status", [
                'count' => $invalidStatusEvents->count(),
                'events' => $invalidStatusEvents->pluck('id')->toArray()
            ]);
        }
        
        return Command::SUCCESS;
    }
}