<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('comments', function (Blueprint $table) {
            if (!Schema::hasColumn('comments', 'liked_by')) {
                $table->json('liked_by')->nullable()->after('likes_count');
            }
            
            // Also ensure likes_count exists with default 0
            if (Schema::hasColumn('comments', 'likes_count')) {
                \DB::statement('ALTER TABLE comments MODIFY likes_count INTEGER DEFAULT 0');
            }
        });
    }

    public function down()
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropColumn('liked_by');
        });
    }
};