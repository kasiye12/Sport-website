<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leagues', function (Blueprint $table) {
            $table->string('external_id')->nullable()->unique()->after('id');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->string('external_id')->nullable()->unique()->after('id');
        });

        Schema::table('sports_events', function (Blueprint $table) {
            $table->string('external_id')->nullable()->unique()->after('id');
        });

        Schema::table('players', function (Blueprint $table) {
            $table->string('external_id')->nullable()->unique()->after('id');
        });
    }

    public function down(): void
    {
        Schema::table('leagues', function (Blueprint $table) {
            $table->dropColumn('external_id');
        });

        Schema::table('teams', function (Blueprint $table) {
            $table->dropColumn('external_id');
        });

        Schema::table('sports_events', function (Blueprint $table) {
            $table->dropColumn('external_id');
        });

        Schema::table('players', function (Blueprint $table) {
            $table->dropColumn('external_id');
        });
    }
};