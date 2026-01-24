<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('sports_events', function (Blueprint $table) {
            // Change match_minute to string to handle values like "90'", "45+2'", "72.47'"
            $table->string('match_minute', 20)->nullable()->change();
        });
    }

    public function down()
    {
        Schema::table('sports_events', function (Blueprint $table) {
            $table->integer('match_minute')->nullable()->change();
        });
    }
};