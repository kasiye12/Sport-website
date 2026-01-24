<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Only add defaults to columns that definitely exist
        Schema::table('teams', function (Blueprint $table) {
            // These are based on your errors
            if (Schema::hasColumn('teams', 'city')) {
                $table->string('city')->default('Unknown City')->change();
            }
            if (Schema::hasColumn('teams', 'stadium')) {
                $table->string('stadium')->default('Unknown Stadium')->change();
            }
            if (Schema::hasColumn('teams', 'short_name')) {
                $table->string('short_name')->default('')->change();
            }
        });

        Schema::table('sports_events', function (Blueprint $table) {
            if (Schema::hasColumn('sports_events', 'venue')) {
                $table->string('venue')->default('Unknown Venue')->change();
            }
            if (Schema::hasColumn('sports_events', 'status')) {
                $table->string('status')->default('scheduled')->change();
            }
            if (Schema::hasColumn('sports_events', 'result')) {
                $table->string('result')->default('TBD')->change();
            }
        });
    }

    public function down()
    {
        // Optional: Remove defaults
    }
};