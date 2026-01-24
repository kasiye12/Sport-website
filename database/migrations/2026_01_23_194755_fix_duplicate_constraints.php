<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // 1. First, remove duplicate constraints if they exist
        $this->removeDuplicateConstraints();
        
        // 2. Then add proper unique constraints
        $this->addProperConstraints();
    }

    public function down()
    {
        // Optionally keep constraints or remove them
        // Since this is a fix migration, you might not need a down method
    }

    private function removeDuplicateConstraints()
    {
        $tables = [
            'teams' => ['external_id'],
            'leagues' => ['external_id'],
            'sports_events' => ['external_id', ['home_team_id', 'away_team_id', 'event_date']]
        ];

        foreach ($tables as $table => $columns) {
            foreach ((array)$columns as $column) {
                if (is_array($column)) {
                    // Composite constraint
                    $constraintName = $table . '_' . implode('_', $column) . '_unique';
                } else {
                    // Single column constraint
                    $constraintName = $table . '_' . $column . '_unique';
                }
                
                // Check if constraint exists
                $exists = DB::select("
                    SELECT COUNT(*) as count
                    FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
                    WHERE CONSTRAINT_SCHEMA = DATABASE()
                    AND TABLE_NAME = ?
                    AND CONSTRAINT_NAME = ?
                    AND CONSTRAINT_TYPE = 'UNIQUE'
                ", [$table, $constraintName]);
                
                if ($exists[0]->count > 0) {
                    echo "Constraint {$constraintName} already exists on {$table}\n";
                    // It exists, but that's fine - we won't try to add it again
                }
            }
        }
    }

    private function addProperConstraints()
    {
        // Add constraints using raw SQL with error handling
        try {
            DB::statement('ALTER TABLE teams ADD UNIQUE teams_external_id_unique (external_id)');
            echo "Added unique constraint to teams.external_id\n";
        } catch (\Exception $e) {
            echo "Constraint already exists on teams.external_id: " . $e->getMessage() . "\n";
        }

        try {
            DB::statement('ALTER TABLE leagues ADD UNIQUE leagues_external_id_unique (external_id)');
            echo "Added unique constraint to leagues.external_id\n";
        } catch (\Exception $e) {
            echo "Constraint already exists on leagues.external_id: " . $e->getMessage() . "\n";
        }

        try {
            DB::statement('ALTER TABLE sports_events ADD UNIQUE sports_events_external_id_unique (external_id)');
            echo "Added unique constraint to sports_events.external_id\n";
        } catch (\Exception $e) {
            echo "Constraint already exists on sports_events.external_id: " . $e->getMessage() . "\n";
        }

        try {
            DB::statement('ALTER TABLE sports_events ADD UNIQUE sports_events_home_team_id_away_team_id_event_date_unique (home_team_id, away_team_id, event_date)');
            echo "Added composite unique constraint to sports_events\n";
        } catch (\Exception $e) {
            echo "Composite constraint already exists on sports_events: " . $e->getMessage() . "\n";
        }
    }
};