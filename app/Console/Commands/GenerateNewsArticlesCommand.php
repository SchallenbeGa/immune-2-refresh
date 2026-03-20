<?php

namespace App\Console\Commands;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use App\Services\AIService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class GenerateNewsArticlesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:generate-news {topic?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a new article based on a news topic';

    /**
     * Execute the console command.
     */
    public function handle(AIService $aiService)
    {
        $topic = $this->argument('topic');

        if (! $topic) {
            // Try to fetch REAL news from RSS
            $realNews = $this->fetchRealNews();
            if ($realNews) {
                $topic = $realNews['title'];
                $this->info("Fetched real news: $topic");
            } else {
                // Fallback topics
                $topics = [
                    'The Future of Laravel',
                    'AI in Web Development',
                    'PHP 8.3 Features',
                    'Modern CSS Techniques',
                    'The Rise of No-Code Tools',
                    'Web Accessibility Best Practices',
                    'Cybersecurity Trends',
                ];
                $topic = $topics[array_rand($topics)];
                $this->info("Using fallback topic: $topic");
            }
        } else {
            $this->info("Generating article for custom topic: $topic");
        }

        try {
            // If we have real news content, pass it as context
            $context = isset($realNews) ? 'Base the article on this real news summary: '.$realNews['description'] : null;

            // We need to update AIService::generateArticle to accept context or include it in topic
            // Quick fix: Append context to topic string for the prompt
            $effectiveTopic = $topic.($context ? '. Context: '.$context : '');

            $generated = $aiService->generateArticle($effectiveTopic, 'informational');

            // Assign to the first user or a specific admin user
            $user = User::first();
            if (! $user) {
                $this->error('No users found to assign the article to.');

                return;
            }

            // Create Article
            $article = Article::create([
                'user_id' => $user->id,
                'is_public' => true,
                'type' => 'news', // Distinguish real news
            ]);

            // Create Translation
            $article->translations()->create([
                'lang' => 'en', // Default language
                'slug' => Str::slug($generated['title']).'-'.uniqid(),
                'title' => $generated['title'],
                'description' => $generated['description'],
                'body' => $generated['content'],
            ]);

            $this->info('Successfully generated article: '.$generated['title']);

        } catch (\Exception $e) {
            $this->error('Failed to generate article: '.$e->getMessage());
        }
    }

    private function fetchRealNews()
    {
        // Get configured feeds or use fallback
        $feedsJson = \App\Domains\Publishing\Models\SiteSetting::val('news_rss_feeds');
        $feeds = $feedsJson ? json_decode($feedsJson, true) : null;

        if (! $feeds || empty($feeds)) {
            $feeds = [
                'http://feeds.bbci.co.uk/news/world/rss.xml',
                'https://rss.nytimes.com/services/xml/rss/nyt/World.xml',
                'https://www.theguardian.com/world/rss',
            ];
        }

        foreach ($feeds as $feed) {
            try {
                $rss = simplexml_load_file($feed);
                if ($rss && isset($rss->channel->item)) {
                    $item = $rss->channel->item[0]; // Get the latest

                    return [
                        'title' => (string) $item->title,
                        'description' => strip_tags((string) $item->description),
                        'link' => (string) $item->link,
                    ];
                }
            } catch (\Exception $e) {
                continue;
            }
        }

        return null;
    }
}
