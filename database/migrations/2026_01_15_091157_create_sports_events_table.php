<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sports_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('home_team_id')->constrained('teams')->onDelete('cascade');
            $table->foreignId('away_team_id')->constrained('teams')->onDelete('cascade');
            $table->foreignId('league_id')->constrained()->onDelete('cascade');
            $table->dateTime('event_date');
            $table->string('venue');
            $table->enum('status', ['scheduled', 'live', 'finished', 'postponed'])->default('scheduled');
            $table->integer('home_team_score')->nullable();
            $table->integer('away_team_score')->nullable();
            $table->json('statistics')->nullable();
            $table->string('broadcast_channel')->nullable();
            $table->timestamps();
            
            $table->index(['event_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sports_events');
    }
};