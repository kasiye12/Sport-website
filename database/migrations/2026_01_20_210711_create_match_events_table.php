<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('match_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('match_id')->constrained('sports_events')->onDelete('cascade');
            $table->integer('minute')->nullable();
            $table->string('period')->nullable(); // first_half, second_half, extra_time, penalties
            $table->string('type'); // goal, yellow_card, red_card, substitution, penalty, own_goal, var_decision
            $table->string('team'); // home or away
            $table->string('player_name')->nullable();
            $table->string('player_id')->nullable();
            $table->string('assist_name')->nullable();
            $table->string('assist_id')->nullable();
            $table->string('detail')->nullable(); // e.g., "Penalty", "Free kick", "Header"
            $table->json('extra_info')->nullable();
            $table->timestamps();
            
            $table->index(['match_id', 'minute']);
            $table->index(['match_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('match_events');
    }
};