<?php

namespace Database\Seeders;

use App\Models\News;
use App\Models\NewsCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class NewsSeeder extends Seeder
{
    public function run()
    {
        // Disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        // Clear existing data in correct order (child tables first)
        DB::table('news_views')->truncate();
        DB::table('news_likes')->truncate();
        DB::table('news_news_category')->truncate();
        DB::table('news_related')->truncate();
        DB::table('news')->truncate();
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        // Get admin user or create one
        $admin = User::where('is_admin', true)->first();
        
        if (!$admin) {
            $admin = User::factory()->create([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
                'is_admin' => true,
                'password' => bcrypt('password'),
            ]);
            $this->command->info('✓ Created admin user for news');
        }
        
        // Get all categories
        $categories = NewsCategory::all();
        
        if ($categories->isEmpty()) {
            $this->command->error('No categories found! Please run NewsCategorySeeder first.');
            return;
        }
        
        // Sample news data
        $newsArticles = [
            [
                'title' => 'Manchester City Secures Victory in Derby Match',
                'content' => '<p>Manchester City displayed a dominant performance against their rivals in the highly anticipated derby match. The team\'s strategic gameplay and exceptional teamwork led them to a convincing 3-1 victory.</p><p>Star player Kevin De Bruyne scored two goals and provided one assist, proving to be the key difference maker. Manager Pep Guardiola praised the team\'s effort, stating, "This was a complete performance from start to finish."</p>',
                'type' => 'article',
                'status' => 'published',
                'is_featured' => true,
                'is_breaking' => false,
                'source' => 'Sports Network',
                'author' => 'John Smith',
                'published_at' => now()->subHours(2),
            ],
            [
                'title' => 'Breaking: Major Transfer Announcement Expected Today',
                'content' => '<p>Sources close to the club have revealed that a major transfer announcement is expected later today. The deal involves a top European player moving to the Premier League in what could be one of the biggest transfers of the season.</p><p>Club officials have called a press conference for 4 PM today, where they are expected to make the official announcement. Fans are eagerly awaiting the news, with speculation running high across social media platforms.</p>',
                'type' => 'breaking',
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => true,
                'source' => 'Transfer Central',
                'author' => 'Sarah Johnson',
                'published_at' => now()->subMinutes(30),
            ],
            [
                'title' => 'Liverpool\'s Star Forward Returns to Training',
                'content' => '<p>Liverpool received a major boost today as their star forward returned to full training after recovering from a hamstring injury. The player has been sidelined for the past three weeks but is now back with the squad.</p><p>Manager Jürgen Klopp confirmed the news in his pre-match press conference, saying, "He\'s looking sharp in training and we\'re delighted to have him back. We\'ll assess his fitness ahead of the weekend match."</p>',
                'type' => 'article',
                'status' => 'published',
                'is_featured' => true,
                'is_breaking' => false,
                'source' => 'Football Daily',
                'author' => 'Michael Brown',
                'published_at' => now()->subDays(1),
            ],
            [
                'title' => 'Champions League Quarter-Final Draw Results',
                'content' => '<p>The draw for the Champions League quarter-finals took place today in Nyon, Switzerland. The matchups have set up some exciting clashes between Europe\'s top clubs.</p><p>Notable fixtures include last year\'s finalists meeting again and a classic rivalry renewed. The first legs are scheduled to take place in two weeks, with teams already beginning their preparations for these crucial matches.</p>',
                'type' => 'article',
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => false,
                'source' => 'European Football',
                'author' => 'David Wilson',
                'published_at' => now()->subHours(5),
            ],
            [
                'title' => 'Interview with Rising Young Talent',
                'content' => '<p>In an exclusive interview, we sat down with one of the most promising young talents in European football. The 19-year-old midfielder discussed his journey, aspirations, and what it\'s like playing at the highest level.</p><p>"I just try to enjoy every moment and learn from the experienced players around me," he said. "My focus is on continuous improvement and helping the team achieve our goals."</p>',
                'type' => 'article',
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => false,
                'source' => 'Youth Football',
                'author' => 'Emma Thompson',
                'published_at' => now()->subDays(2),
            ],
            [
                'title' => 'Tactical Analysis: How Team Changed Their Formation',
                'content' => '<p>In-depth analysis of how a top team successfully changed their tactical formation mid-season. The switch from a traditional 4-3-3 to a more flexible 3-4-3 system has yielded impressive results.</p><p>We break down the strategic advantages, player roles in the new system, and how this change has impacted their defensive stability and attacking threat. Statistical analysis shows a 25% increase in goal-scoring opportunities since the switch.</p>',
                'type' => 'article',
                'status' => 'published',
                'is_featured' => true,
                'is_breaking' => false,
                'source' => 'Tactical Review',
                'author' => 'Coach Analysis',
                'published_at' => now()->subDays(3),
            ],
            [
                'title' => 'Major League Announces New Broadcasting Deal',
                'content' => '<p>A major sports league has announced a groundbreaking new broadcasting deal worth billions. The agreement secures television rights for the next five seasons and includes expanded digital coverage.</p><p>The deal will bring games to a wider audience globally and includes innovative features like multiple camera angles, in-depth statistics, and enhanced viewer interactivity. League officials described it as "a game-changer for fan engagement."</p>',
                'type' => 'article',
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => false,
                'source' => 'Broadcast News',
                'author' => 'Media Reporter',
                'published_at' => now()->subDays(4),
            ],
            [
                'title' => 'Video: Top 10 Goals of the Month',
                'content' => '<p>Watch our compilation of the top 10 goals scored across all leagues this month. From spectacular long-range strikes to delicate chips and team goals, this collection showcases the best of football artistry.</p><p>Each goal is analyzed with slow-motion replays and expert commentary explaining what made each strike so special. Don\'t miss number 3 - it\'s already being called a goal of the season contender!</p>',
                'type' => 'video',
                'status' => 'published',
                'is_featured' => true,
                'is_breaking' => false,
                'source' => 'Video Highlights',
                'author' => 'Highlight Reel',
                'published_at' => now()->subDays(5),
            ],
            [
                'title' => 'Podcast: Season Review and Predictions',
                'content' => '<p>Listen to our latest podcast episode where we review the current season and make predictions for the upcoming matches. Our panel of experts discusses key moments, standout players, and what to expect in the final stretch of the season.</p><p>Special guests include former players and coaches who provide unique insights into team dynamics and tactical decisions. Available on all major podcast platforms.</p>',
                'type' => 'podcast',
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => false,
                'source' => 'Sports Podcast',
                'author' => 'Podcast Team',
                'published_at' => now()->subDays(6),
            ],
            [
                'title' => 'Youth Academy Produces Another Star',
                'content' => '<p>A youth academy has once again proven its worth by producing another top-tier talent. The 17-year-old striker has been called up to the first team after impressing in youth competitions.</p><p>"He has all the qualities to succeed at the highest level," said the academy director. "His work ethic, technical ability, and football intelligence are exceptional for his age."</p>',
                'type' => 'article',
                'status' => 'published',
                'is_featured' => false,
                'is_breaking' => false,
                'source' => 'Academy News',
                'author' => 'Youth Reporter',
                'published_at' => now()->subDays(7),
            ],
        ];
        
        $createdCount = 0;
        
        // Create news articles
        foreach ($newsArticles as $article) {
            $news = News::create([
                'title' => $article['title'],
                'slug' => Str::slug($article['title']) . '-' . Str::random(6),
                'excerpt' => Str::limit(strip_tags($article['content']), 150),
                'content' => $article['content'],
                'image' => null,
                'thumbnail' => null,
                'source' => $article['source'],
                'source_url' => 'https://example.com/news/' . Str::slug($article['title']),
                'author' => $article['author'],
                'user_id' => $admin->id,
                'type' => $article['type'],
                'status' => $article['status'],
                'is_featured' => $article['is_featured'],
                'is_breaking' => $article['is_breaking'],
                'allow_comments' => true,
                'view_count' => rand(100, 5000),
                'like_count' => rand(50, 1000),
                'share_count' => rand(10, 500),
                'comment_count' => rand(5, 200),
                'tags' => json_encode(['football', 'sports', 'news']),
                'published_at' => $article['published_at'],
            ]);
            
            // Attach random categories (1-3 categories per article)
            $randomCategories = $categories->random(rand(1, 3));
            $news->categories()->attach($randomCategories);
            
            $createdCount++;
        }
        
        $this->command->info('✓ News articles seeded successfully!');
        $this->command->info("Total news created: {$createdCount}");
    }
}