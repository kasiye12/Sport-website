<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Fix teams table - only modify columns that exist
        if (Schema::hasColumn('teams', 'city')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('city')->default('Unknown City')->change();
            });
        }
        
        if (Schema::hasColumn('teams', 'stadium')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('stadium')->default('Unknown Stadium')->change();
            });
        }
        
        if (Schema::hasColumn('teams', 'short_name')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('short_name')->nullable()->default('')->change();
            });
        }

        // Fix sports_events table - only modify columns that exist
        if (Schema::hasColumn('sports_events', 'venue')) {
            Schema::table('sports_events', function (Blueprint $table) {
                $table->string('venue')->default('Unknown Venue')->change();
            });
        }
        
        // Check what name column exists for events
        if (Schema::hasColumn('sports_events', 'name')) {
            Schema::table('sports_events', function (Blueprint $table) {
                $table->string('name')->default('Match')->change();
            });
        } elseif (Schema::hasColumn('sports_events', 'event_name')) {
            Schema::table('sports_events', function (Blueprint $table) {
                $table->string('event_name')->default('Match')->change();
            });
        } elseif (Schema::hasColumn('sports_events', 'title')) {
            Schema::table('sports_events', function (Blueprint $table) {
                $table->string('title')->default('Match')->change();
            });
        }
        
        if (Schema::hasColumn('sports_events', 'status')) {
            Schema::table('sports_events', function (Blueprint $table) {
                $table->string('status')->default('scheduled')->change();
            });
        }
        
        if (Schema::hasColumn('sports_events', 'result')) {
            Schema::table('sports_events', function (Blueprint $table) {
                $table->string('result')->default('TBD')->change();
            });
        }
    }

    public function down()
    {
        // Remove defaults if needed
        if (Schema::hasColumn('teams', 'city')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('city')->default(null)->change();
            });
        }
        
        if (Schema::hasColumn('teams', 'stadium')) {
            Schema::table('teams', function (Blueprint $table) {
                $table->string('stadium')->default(null)->change();
            });
        }
        
        if (Schema::hasColumn('sports_events', 'venue')) {
            Schema::table('sports_events', function (Blueprint $table) {
                $table->string('venue')->default(null)->change();
            });
        }
    }
};