<?php

namespace App\Console\Commands;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Domains\Publishing\Models\Tag;
use App\Services\ImportProgressTracker;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ImportArticleCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'import:article {--file= : The path to the articles.json file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import articles from a JSON file';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $jobId = session('import_job_id');
        $tracker = $jobId ? new ImportProgressTracker($jobId, 100, 'articles') : null;

        $path = $this->option('file') ?: base_path('articles.json');

        if (!File::exists($path)) {
            $this->warn("File not found at {$path}");
            if ($tracker) {
                $tracker->fail("File not found at {$path}");
            }
            return self::FAILURE;
        }

        if ($tracker) {
            $tracker->update(10, 'Reading file...');
        }
        $this->info("Reading {$path}...");

        $json = File::get($path);

        // Handle BOM if present
        if (substr($json, 0, 3) == pack("CCC", 0xEF, 0xBB, 0xBF)) {
            $json = substr($json, 3);
        }

        $articles = json_decode($json, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->error('Invalid JSON: ' . json_last_error_msg());
            if ($tracker) {
                $tracker->fail('Invalid JSON: ' . json_last_error_msg());
            }
            return self::FAILURE;
        }

        if (!is_array($articles)) {
            $this->error('JSON should contain an array of articles.');
            if ($tracker) {
                $tracker->fail('Invalid JSON format.');
            }
            return self::FAILURE;
        }

        $totalArticles = count($articles);
        if ($tracker) {
            $tracker->update(20, "Importing {$totalArticles} articles...");
        }
        $this->info("Found {$totalArticles} articles to import...");

        DB::beginTransaction();
        try {
            $count = 0;
            foreach ($articles as $articleData) {
                $count++;
                if ($tracker && $totalArticles > 0) {
                    $progress = 20 + floor(($count / $totalArticles) * 70);
                    $tracker->update((int) $progress, "Importing article {$count}/{$totalArticles}...");
                }

                // Create Article
                $article = Article::create([
                    'user_id' => $articleData['user_id'] ?? 1,
                    'section_id' => $articleData['section_id'] ?? null,
                    'is_public' => $articleData['is_public'] ?? true,
                    'type' => $articleData['type'] ?? 'post',
                    'position' => $articleData['position'] ?? 0,
                    'price' => $articleData['price'] ?? null,
                    'sku' => $articleData['sku'] ?? null,
                ]);

                // Attach Tags
                if (!empty($articleData['tags']) && is_array($articleData['tags'])) {
                    $tagIds = [];
                    foreach ($articleData['tags'] as $tagName) {
                        $tag = Tag::firstOrCreate(['name' => $tagName]);
                        $tagIds[] = $tag->id;
                    }
                    $article->tags()->attach($tagIds);
                }

                // Create Translations
                if (!empty($articleData['translations']) && is_array($articleData['translations'])) {
                    foreach ($articleData['translations'] as $lang => $transData) {
                        $title = $transData['title'] ?? 'Untitled';
                        $slug = $transData['slug'] ?? Str::slug($title . '-' . $lang);
                        $blocks = $transData['blocks'] ?? [];

                        $body = '';
                        if (function_exists('view') && view()->exists('articles.builder')) {
                            try {
                                $body = view('articles.builder', ['blocks' => $blocks])->render();
                            } catch (\Exception $e) {
                                $this->warn("Failed to render blocks for article ID {$article->id} ($lang): " . $e->getMessage());
                            }
                        }

                        ArticleTranslation::create([
                            'article_id' => $article->id,
                            'lang' => $lang,
                            'slug' => $slug,
                            'title' => $title,
                            'description' => $transData['description'] ?? '',
                            'body' => $body,
                            'content' => json_encode($blocks, JSON_UNESCAPED_UNICODE),
                        ]);
                    }
                }
            }

            DB::commit();

            if ($tracker) {
                $tracker->complete('Articles imported successfully!');
            }
            $this->info("Successfully imported {$totalArticles} articles.");

            return self::SUCCESS;
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error('Import failed: ' . $e->getMessage());
            if ($tracker) {
                $tracker->fail('Import failed: ' . $e->getMessage());
            }
            return self::FAILURE;
        }
    }
}
