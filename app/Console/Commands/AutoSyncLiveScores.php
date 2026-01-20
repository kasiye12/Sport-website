<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class AutoSyncLiveScores extends Command
{
    protected $signature = 'scores:auto-sync';
    protected $description = 'Auto-sync live scores every minute';

    public function handle()
    {
        $this->info('🔄 Auto-syncing live scores...');
        
        // Run the sync command with --live flag
        $this->call('sports:sync', [
            '--sport' => 'soccer',
            '--live' => true,
        ]);
        
        $this->info('✅ Auto-sync completed at ' . now()->toDateTimeString());
    }
}