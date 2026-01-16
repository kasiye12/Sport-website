<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('players', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('position');
            $table->integer('jersey_number');
            $table->foreignId('team_id')->constrained()->onDelete('cascade');
            $table->string('nationality');
            $table->date('date_of_birth');
            $table->integer('height')->nullable();
            $table->integer('weight')->nullable();
            $table->string('photo')->nullable();
            $table->json('stats')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('players');
    }
};