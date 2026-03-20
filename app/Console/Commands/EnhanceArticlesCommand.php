<?php

namespace App\Console\Commands;

use App\Domains\Publishing\Models\ArticleTranslation;
use App\Services\AIService;
use Illuminate\Console\Command;

class EnhanceArticlesCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:enhance {--limit=5}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Enhance existing articles using AI';

    /**
     * Execute the console command.
     */
    public function handle(AIService $aiService)
    {
        $limit = $this->option('limit');
        $this->info("Scanning for articles to enhance (Limit: $limit)...");

        // Find articles that have a body but no 'json' content (legacy/simple articles)
        // avoiding complex builder articles for now
        $translations = ArticleTranslation::whereNotNull('body')
            ->whereNull('content') // Assuming 'content' is the JSON builder field
            ->where('body', '!=', '')
            ->inRandomOrder()
            ->limit($limit)
            ->get();

        if ($translations->isEmpty()) {
            $this->info('No suitable articles found to enhance.');

            return;
        }

        foreach ($translations as $translation) {
            $this->info("Enhancing article: {$translation->title}");

            try {
                $enhanced = $aiService->enhanceArticle($translation->title, $translation->body);

                $translation->update([
                    'title' => $enhanced['title'],
                    'body' => $enhanced['content'], // AI returns HTML content
                    // 'description' => ... could also enhance description
                ]);

                $this->info("Successfully enhanced: {$translation->title}");
            } catch (\Exception $e) {
                $this->error("Failed to enhance '{$translation->title}': ".$e->getMessage());
            }
        }
    }
}
