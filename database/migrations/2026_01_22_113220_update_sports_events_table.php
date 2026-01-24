<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sports_events', function (Blueprint $table) {

            if (!Schema::hasColumn('sports_events', 'external_id')) {
                $table->string('external_id')->nullable()->unique()->after('id');
            }

            if (!Schema::hasColumn('sports_events', 'match_minute')) {
                $table->string('match_minute')->nullable()->after('away_team_score');
            }

            if (!Schema::hasColumn('sports_events', 'statistics')) {
                $table->json('statistics')->nullable()->after('match_minute');
            }

            if (!Schema::hasColumn('sports_events', 'venue')) {
                $table->string('venue')->nullable()->after('statistics');
            }

            if (!Schema::hasColumn('sports_events', 'last_sync')) {
                $table->timestamp('last_sync')->nullable()->after('broadcast_channel');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sports_events', function (Blueprint $table) {

            if (Schema::hasColumn('sports_events', 'external_id')) {
                $table->dropUnique(['external_id']);
                $table->dropColumn('external_id');
            }

            $columns = [
                'match_minute',
                'statistics',
                'venue',
                'last_sync',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('sports_events', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
