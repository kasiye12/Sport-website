<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['user', 'admin', 'editor'])->default('user');
            $table->string('avatar')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('phone')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('timezone')->default('UTC');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role', 'avatar', 'is_active', 'phone', 'last_login_at', 'timezone']);
        });
    }
};