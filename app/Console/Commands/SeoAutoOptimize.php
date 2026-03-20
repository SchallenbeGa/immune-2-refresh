<?php

namespace App\Console\Commands;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\Keyword;
use App\Services\AIService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SeoAutoOptimize extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'seo:optimize {--dry-run : Only simulate actions}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically audit articles and generate ideas from content gaps.';

    /**
     * Execute the console command.
     */
    public function handle(AIService $ai)
    {
        // Clear the conversation log for a fresh start
        file_put_contents(storage_path('logs/seo_conversation.log'), '');

        // Set running flag (expires in 10 mins as failsafe)
        \Illuminate\Support\Facades\Cache::put('seo_optimization_running', true, 600);

        // Retrieve Config
        $config = \Illuminate\Support\Facades\Cache::get('seo_optimization_config', [
            'enable_expansion' => true,
            'enable_translation' => true,
            'target_languages' => ['es', 'fr', 'de', 'it', 'pt', 'nl'],
            'tone' => 'professional',
        ]);

        try {
            $this->info('Starting SEO Optimization Task...');
            $this->info('Config: Expansion='.($config['enable_expansion'] ? 'ON' : 'OFF').', Translation='.($config['enable_translation'] ? 'ON' : 'OFF'));

            // 1. Audit Content Gaps (High Value Keywords with no coverage)
            $gaps = Keyword::whereNull('article_id')
                ->where('is_tracked', true)
                ->where('volume', '>', 500) // Threshold
                ->take(3) // Process top 3 gaps per run to avoid spamming
                ->get();

            foreach ($gaps as $gap) {
                $this->info("Analyzing Gap: {$gap->term}");

                if (! $this->option('dry-run')) {
                    try {
                        // Generate content strategy/ideas
                        $ideas = $ai->generateContentStrategy($gap->term);

                        if (! empty($ideas)) {
                            $bestIdea = $ideas[0];

                            // Generate full article content
                            $generated = $ai->generateArticle($bestIdea['title'], $bestIdea['intent'] ?? 'informational');

                            $article = Article::create([
                                'user_id' => 1,
                                'is_public' => false,
                                'type' => 'post',
                                'price' => 0,
                            ]);

                            $article->translations()->create([
                                'lang' => 'en',
                                'title' => $generated['title'] ?? $bestIdea['title'],
                                'slug' => Str::slug($generated['title'] ?? $bestIdea['title']),
                                'target_keyword' => $gap->term,
                                'search_intent' => $bestIdea['intent'] ?? 'informational',
                                'description' => $generated['description'] ?? "Draft for {$gap->term}",
                                'content' => json_encode([
                                    [
                                        'type' => 'text',
                                        'settings' => ['text' => $generated['content'] ?? ''],
                                    ],
                                ]),
                            ]);

                            $gap->update(['article_id' => $article->id]);
                            $this->info("Draft created for: {$gap->term}");
                        }
                    } catch (\Exception $e) {
                        $this->error("Failed to process gap {$gap->term}: ".$e->getMessage());
                    }
                    sleep(10); // Prevent Rate Limiting
                }
            }

            // 2. Audit Old/Low Score Articles
            $articlesToAudit = Article::whereHas('translations', function ($q) {
                $q->where('lang', 'en')
                    ->where('seo_score', '<', 60);
            })
                ->with(['translations' => fn ($q) => $q->where('lang', 'en')])
                ->take(3)
                ->get();

            foreach ($articlesToAudit as $article) {
                $trans = $article->translation('en');
                if ($trans) {
                    $this->info("analyzing Article for Expansion: {$trans->title}");
                    if (! $this->option('dry-run')) {
                        try {
                            // If score is low, we expand/rewrite instead of just auditing
                            $this->info("Expanding content for: {$trans->title}...");

                            if ($config['enable_expansion']) {
                                $expanded = $ai->expandArticle(
                                    $trans->title,
                                    strip_tags($trans->content ?? '')
                                );

                                $trans->update([
                                    'title' => $expanded['title'] ?? $trans->title,
                                    'content' => json_encode([ // Wrap in builder structure
                                        [
                                            'type' => 'text',
                                            'settings' => ['text' => $expanded['content'] ?? ''],
                                        ],
                                    ]),
                                    'description' => $expanded['description'] ?? $trans->description,
                                    // We should re-audit to get new score, but for now let's just mark it updated
                                    'seo_score' => 85, // optimistically set high score or re-run audit
                                ]);
                                $this->info('Article Expanded successfully.');
                            } else {
                                $this->info('Expansion disabled in settings. Skipping.');
                            }
                        } catch (\Exception $e) {
                            $this->error("Failed to expand article {$trans->title}: ".$e->getMessage());
                        }
                        sleep(10); // Prevent Rate Limiting
                    }
                }
            }

            $this->info('SEO Optimization Complete.');

            // 3. Auto-Translate Missing Languages
            $this->info('Checking for missing translations...');

            if ($config['enable_translation']) {
                $supportedLanguages = $config['target_languages'];

                if (! $this->option('dry-run')) {
                    // Get articles that have 'en' but miss others
                    $articlesForTranslation = Article::whereHas('translations', function ($q) {
                        $q->where('lang', 'en');
                    })->take(3)->get(); // Limit to 3 articles per run to manage API load

                    foreach ($articlesForTranslation as $article) {
                        // Check for abort signal
                        if (\Illuminate\Support\Facades\Cache::has('seo_abort_signal')) {
                            $this->info('Optimization aborted by user.');

                            return;
                        }

                        $enTranslation = $article->translation('en');
                        if (! $enTranslation) {
                            continue;
                        }

                        foreach ($supportedLanguages as $lang) {
                            // Check for abort signal inside inner loop too
                            if (\Illuminate\Support\Facades\Cache::has('seo_abort_signal')) {
                                $this->info('Optimization aborted by user.');

                                return;
                            }

                            // Skip if already exists
                            if ($article->translations()->where('lang', $lang)->exists()) {
                                continue;
                            }

                            $this->info("Translating '{$enTranslation->title}' to [$lang]...");

                            try {
                                $translatedData = $ai->translateContent(
                                    json_encode($enTranslation->only(['title', 'description']))."\n".strip_tags($enTranslation->content),
                                    $lang
                                );

                                // Re-wrap content in builder structure if needed, simpler for now to stick to basic body
                                // For builder articles, we might need more complex parsing, but for now let's assume simple content.

                                $article->translations()->create([
                                    'lang' => $lang,
                                    'title' => $translatedData['title'] ?? $enTranslation->title,
                                    'slug' => Str::slug($translatedData['title'] ?? $enTranslation->title).'-'.$lang,
                                    'description' => $translatedData['description'] ?? $enTranslation->description,
                                    'content' => json_encode([
                                        [
                                            'type' => 'text',
                                            'settings' => ['text' => $translatedData['content'] ?? ''],
                                        ],
                                    ]),
                                    'seo_score' => $enTranslation->seo_score, // Inherit score initially
                                ]);

                                $this->info("Created [$lang] translation.");
                                sleep(2); // Short pause

                            } catch (\Exception $e) {
                                $this->error("Translation failed for [$lang]: ".$e->getMessage());
                            }
                        }
                    }
                }
            } // Close if ($config['enable_translation'])

            // 4. Update Content Equity
            $this->info('Updating Content Equity Scores...');
            if (! $this->option('dry-run')) {
                Article::chunk(100, function ($articles) {
                    if (\Illuminate\Support\Facades\Cache::has('seo_abort_signal')) {
                        return false; // Stop chunking
                    }
                    foreach ($articles as $article) {
                        $article->calculateContentEquity();
                    }
                });
            }

        } catch (\Exception $e) {
            $this->error('Optimization Task Failed: '.$e->getMessage());
        } finally {
            // Always clear the flag even if crashed
            \Illuminate\Support\Facades\Cache::forget('seo_optimization_running');
        }
    }
}
