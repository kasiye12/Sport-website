<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('comments', function (Blueprint $table) {
            // Check and add missing columns
            if (!Schema::hasColumn('comments', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable()->after('user_id');
                $table->foreign('parent_id')->references('id')->on('comments')->onDelete('cascade');
            }
            
            if (!Schema::hasColumn('comments', 'likes_count')) {
                $table->integer('likes_count')->default(0)->after('content');
            }
            
            if (!Schema::hasColumn('comments', 'is_approved')) {
                $table->boolean('is_approved')->default(true)->after('likes_count');
            }
            
            if (!Schema::hasColumn('comments', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('is_approved');
            }
            
            if (!Schema::hasColumn('comments', 'is_edited')) {
                $table->boolean('is_edited')->default(false)->after('is_pinned');
            }
            
            if (!Schema::hasColumn('comments', 'mentions')) {
                $table->json('mentions')->nullable()->after('is_edited');
            }
            
            if (!Schema::hasColumn('comments', 'commentable_id')) {
                $table->unsignedBigInteger('commentable_id')->after('mentions');
            }
            
            if (!Schema::hasColumn('comments', 'commentable_type')) {
                $table->string('commentable_type')->after('commentable_id');
            }
        });
    }

    public function down()
    {
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['parent_id']);
            $table->dropColumn([
                'parent_id',
                'likes_count',
                'is_approved',
                'is_pinned',
                'is_edited',
                'mentions',
                'commentable_id',
                'commentable_type'
            ]);
        });
    }
};