<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Services\Api\SportsDataIOService;

class ProcessSportsDataBatch implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, SerializesModels;

    protected $sport;
    protected $date;
    protected $options;

    public function __construct($sport, $date = null, $options = [])
    {
        $this->sport = $sport;
        $this->date = $date ?? date('Y-m-d');
        $this->options = $options;
    }

    public function handle()
    {
        if ($this->batch()->cancelled()) {
            return;
        }

        try {
            $service = new SportsDataIOService();
            
            switch ($this->sport) {
                case 'nba':
                    $data = $service->getNbaGames($this->date);
                    $this->processGames($data, 'basketball');
                    break;
                    
                case 'mlb':
                    $data = $service->getMlbGames($this->date);
                    $this->processGames($data, 'baseball');
                    break;
                    
                case 'nfl':
                    $data = $service->getNflGames(date('Y'), $this->options['week'] ?? null);
                    $this->processGames($data, 'american-football');
                    break;
            }

            // Update batch progress
            $this->batch()->progress++;

        } catch (\Exception $e) {
            \Log::error("Batch processing failed for {$this->sport}: " . $e->getMessage());
            $this->fail($e);
        }
    }

    private function processGames($games, $sportType)
    {
        foreach ($games as $game) {
            ProcessSingleGame::dispatch($game, $sportType);
        }
    }
}

// Single game processing job
class ProcessSingleGame implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, SerializesModels;

    protected $game;
    protected $sportType;

    public function __construct($game, $sportType)
    {
        $this->game = $game;
        $this->sportType = $sportType;
    }

    public function handle()
    {
        // Process individual game
        \App\Models\SportsEvent::processApiGame($this->game, $this->sportType);
    }
}