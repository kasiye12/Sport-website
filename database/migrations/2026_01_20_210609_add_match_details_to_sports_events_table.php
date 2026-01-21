<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sports_events', function (Blueprint $table) {
            // Match timing
            $table->integer('match_minute')->nullable()->after('status');
            $table->string('match_period')->nullable()->after('match_minute'); // first_half, second_half, extra_time, penalties
            $table->string('match_clock')->nullable()->after('match_period'); // Live clock time
            
            // Additional match info
            $table->string('referee')->nullable()->after('venue');
            $table->json('match_events')->nullable()->after('statistics'); // Goals, cards, substitutions
            $table->json('lineups')->nullable()->after('match_events');
            $table->json('match_stats')->nullable()->after('lineups'); // Possession, shots, etc.
            
            // Halftime score
            $table->integer('home_team_halftime_score')->nullable()->after('home_team_score');
            $table->integer('away_team_halftime_score')->nullable()->after('away_team_score');
        });
    }

    public function down(): void
    {
        Schema::table('sports_events', function (Blueprint $table) {
            $table->dropColumn([
                'match_minute',
                'match_period',
                'match_clock',
                'referee',
                'match_events',
                'lineups',
                'match_stats',
                'home_team_halftime_score',
                'away_team_halftime_score'
            ]);
        });
    }
};