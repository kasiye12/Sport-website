<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('image')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('source')->nullable();
            $table->string('source_url')->nullable();
            $table->string('author')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('article'); // article, breaking, video, podcast
            $table->string('status')->default('draft'); // draft, published, archived
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_breaking')->default(false);
            $table->boolean('allow_comments')->default(true);
            $table->integer('view_count')->default(0);
            $table->integer('like_count')->default(0);
            $table->integer('share_count')->default(0);
            $table->integer('comment_count')->default(0);
            $table->json('tags')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['status', 'published_at']);
            $table->index('type');
            $table->index('is_featured');
            $table->index('is_breaking');
        });
        
        // News categories pivot table
        Schema::create('news_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('color')->default('#3B82F6');
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        
        // News to categories pivot
        Schema::create('news_news_category', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained()->cascadeOnDelete();
            $table->foreignId('news_category_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            $table->unique(['news_id', 'news_category_id']);
        });
        
        // News to teams/leagues relationships
        Schema::create('news_related', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained()->cascadeOnDelete();
            $table->morphs('related'); // team, league, player, event
            $table->string('relation_type')->default('tagged'); // tagged, featured, main
            $table->timestamps();
            
            $table->unique(['news_id', 'related_id', 'related_type']);
        });
        
        // News likes
        Schema::create('news_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            
            $table->unique(['news_id', 'user_id']);
        });
        
        // News views tracking
        Schema::create('news_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained()->cascadeOnDelete();
            $table->string('session_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            
            $table->index(['news_id', 'session_id']);
            $table->index(['news_id', 'user_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('news_views');
        Schema::dropIfExists('news_likes');
        Schema::dropIfExists('news_related');
        Schema::dropIfExists('news_news_category');
        Schema::dropIfExists('news_categories');
        Schema::dropIfExists('news');
    }
};