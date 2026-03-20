<?php

namespace App\Console\Commands;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use App\Services\AIService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SEOStrategizeCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:strategize {topic?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate a high-value content strategy and draft articles.';

    /**
     * Execute the console command.
     */
    public function handle(AIService $aiService)
    {
        $topic = $this->argument('topic') ?? 'SaaS Growth Strategies'; // Default fallback
        $this->info("Generating strategy for topic: $topic");

        try {
            $ideas = $aiService->generateContentStrategy($topic);

            $this->table(
                ['Title', 'Intent', 'Keyword', 'Persona'],
                array_map(fn ($idea) => [
                    Str::limit($idea['title'], 50),
                    $idea['intent'],
                    $idea['target_keyword'],
                    $idea['target_persona'],
                ], $ideas)
            );

            if ($this->confirm('Do you want to generate drafts for these ideas?')) {
                $user = User::first(); // Assign to admin

                foreach ($ideas as $idea) {
                    $this->info("Generating draft: {$idea['title']}...");

                    // reuse generateArticle logic or create a specialized 'generateCommercialArticle'
                    // For now, we use the basic generator but with the specific optimized title
                    $generated = $aiService->generateArticle($idea['title'].' (Focus on '.$idea['target_keyword'].' for '.$idea['target_persona'].')');

                    $article = Article::create([
                        'user_id' => $user->id,
                        'is_public' => false, // Draft mode
                        'monetization_type' => $idea['intent'] === 'transactional' ? 'affiliate' : 'ads',
                        'type' => 'post',
                    ]);

                    $article->translations()->create([
                        'lang' => 'en',
                        'slug' => Str::slug($idea['title']).'-'.uniqid(),
                        'title' => $idea['title'], // Ensure we use the SEO optimized title
                        'target_keyword' => $idea['target_keyword'],
                        'search_intent' => $idea['intent'],
                        'target_persona' => $idea['target_persona'],
                        'description' => $generated['description'],
                        'body' => $generated['content'],
                    ]);
                }
                $this->info('Drafts generated successfully.');
            }

        } catch (\Exception $e) {
            $this->error('Failed to generate strategy: '.$e->getMessage());
        }
    }
}
