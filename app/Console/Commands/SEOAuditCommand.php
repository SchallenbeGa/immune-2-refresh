<?php

namespace App\Console\Commands;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Services\AIService;
use Illuminate\Console\Command;

class SEOAuditCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'articles:seo-audit {--limit=10} {--min-score=50}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Audit existing articles for SEO score, intent, and monetization potential.';

    /**
     * Execute the console command.
     */
    public function handle(AIService $aiService)
    {
        $limit = $this->option('limit');
        $this->info("Starting SEO Audit (Limit: $limit)...");

        // Find existing translations that haven't been scored yet (seo_score = 0)
        // or just pick random ones for continuous improvement
        $translations = ArticleTranslation::where('seo_score', 0)
            ->whereNotNull('body')
            ->limit($limit)
            ->get();

        if ($translations->isEmpty()) {
            $this->info('No un-audited articles found. Checking for low-scoring articles to re-audit...');
            $translations = ArticleTranslation::whereNotNull('body')
                ->inRandomOrder()
                ->limit($limit)
                ->get();
        }

        foreach ($translations as $translation) {
            $this->info("Auditing: {$translation->title}");

            try {
                // Perform Audit
                $auditResult = $aiService->auditArticle($translation->title, $translation->body, $translation->target_keyword);

                // Update Translation
                $translation->update([
                    'seo_score' => $auditResult['seo_score'] ?? 0,
                    'search_intent' => $auditResult['search_intent'] ?? null,
                    'target_keyword' => $auditResult['primary_keyword'] ?? null,
                    // Store tips/missing topics in a dedicated column or log if needed
                ]);

                // Update Article (Parent) Monetization Fields
                if ($translation->article) {
                    $translation->article->update([
                        'monetization_type' => $auditResult['suggested_monetization_type'] ?? 'none',
                        'monetization_potential' => $auditResult['monetization_potential'] ?? 0,
                        'content_equity_score' => $auditResult['seo_score'] ?? 0, // Using SEO score as proxy for equity for now
                    ]);
                }

                $this->info("✔ Scored: {$auditResult['seo_score']} | Intent: ".($auditResult['search_intent'] ?? 'N/A').' | Potential: '.($auditResult['monetization_potential'] ?? 0));

            } catch (\Exception $e) {
                $this->error("✘ Failed to audit '{$translation->title}': ".$e->getMessage());
            }
        }
    }
}
