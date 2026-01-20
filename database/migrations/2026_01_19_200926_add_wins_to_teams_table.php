<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->integer('wins')->default(0)->after('founded_year');
            $table->integer('losses')->default(0)->after('wins');
            $table->integer('draws')->default(0)->after('losses');
            $table->integer('points')->default(0)->after('draws');
        });
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn(['wins', 'losses', 'draws', 'points']);
        });
    }
};