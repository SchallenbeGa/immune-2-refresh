<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use App\Domains\Publishing\Models\Keyword;
use App\Services\AIService;
use Illuminate\Http\Request;

class SeoManagerController extends Controller
{
    public function index()
    {
        $stats = [
            'total_articles' => Article::count(),
            'tracked_keywords' => Keyword::where('is_tracked', true)->count(),
            'avg_seo_score' => round(ArticleTranslation::avg('seo_score') ?? 0, 1),
            'commercial_intent_count' => Keyword::where('intent', 'commercial')->count(),
        ];

        $opportunities = Keyword::whereNull('article_id')
            ->where('is_tracked', true)
            ->orderByDesc('volume')
            ->limit(10)
            ->get();

        $articles = Article::with('translations')
            ->orderByDesc('updated_at')
            ->limit(10)
            ->get();

        $nav_active = 'seo-dashboard';
        $navbar_active = 'administration';

        $is_running = \Illuminate\Support\Facades\Cache::has('seo_optimization_running');

        // Get active languages excluding English (source)
        $targetLanguages = \App\Domains\Publishing\Models\Language::where('active', true)
            ->where('code', '!=', 'en')
            ->get();

        return view('administration.seo-manager.index', compact('stats', 'opportunities', 'articles', 'nav_active', 'navbar_active', 'is_running', 'targetLanguages'));
    }

    public function keywords(Request $request)
    {
        $query = Keyword::query();

        if ($request->has('search')) {
            $query->where('term', 'like', '%'.$request->search.'%');
        }

        $keywords = $query->with('article.translations')
            ->orderByDesc('volume')
            ->paginate(20);

        $nav_active = 'seo-keywords';
        $navbar_active = 'administration';

        return view('administration.seo-manager.keywords', compact('keywords', 'nav_active', 'navbar_active'));
    }

    public function storeKeyword(Request $request)
    {
        $validated = $request->validate([
            'term' => 'required|string|unique:keywords,term',
            'intent' => 'nullable|in:informational,commercial,transactional,navigational',
        ]);

        Keyword::create([
            'term' => $validated['term'],
            'intent' => $validated['intent'],
            'is_tracked' => true,
        ]);

        return redirect()->back()->with('success', 'Keyword added successfully');
    }

    public function audit(Article $article, AIService $ai)
    {
        $translation = $article->translation('en'); // Assuming English primarily
        if (! $translation) {
            return redirect()->back()->with('error', 'No English content to audit.');
        }

        $result = $ai->auditArticle(
            $translation->title,
            strip_tags($translation->content), // Pass raw text
            $translation->target_keyword
        );

        // Update Translation with AI Suggestions
        $translation->update([
            'seo_score' => $result['seo_score'] ?? $translation->seo_score,
            'search_intent' => $result['search_intent'] ?? $translation->search_intent,
        ]);

        // If a primary keyword was detected and we don't have it, maybe track it?
        if (! empty($result['primary_keyword'])) {
            // Logic to update keyword...
            // For now just Flash message
        }

        return redirect()->back()->with('success', 'Article audited. Score: '.($result['seo_score'] ?? 'N/A'));
    }

    public function generateIdeas(Request $request, AIService $ai)
    {
        $topic = $request->input('topic');
        if (! $topic) {
            return redirect()->back()->with('error', 'Topic is required');
        }

        $ideas = $ai->generateContentStrategy($topic);

        // Store ideas in session or returning view to show them
        // For simplicity, let's just dump them or pass to view.
        // Real implementation would probably save these as "Draft" concepts.

        return view('administration.seo-manager.ideas', compact('ideas', 'topic'));
    }

    public function runAutomation(\Illuminate\Http\Request $request)
    {
        try {
            \Illuminate\Support\Facades\Cache::forget('seo_abort_signal');

            // Store configuration in cache for the command to pick up
            $config = $request->validate([
                'enable_expansion' => 'boolean',
                'enable_translation' => 'boolean',
                'target_languages' => 'array',
                'tone' => 'string|in:professional,casual,journalistic',
            ]);

            // Default values if not provided
            $finalConfig = array_merge([
                'enable_expansion' => true,
                'enable_translation' => true,
                'target_languages' => \App\Domains\Publishing\Models\Language::where('active', true)->where('code', '!=', 'en')->pluck('code')->toArray(),
                'tone' => 'professional',
            ], $config);

            \Illuminate\Support\Facades\Cache::put('seo_optimization_config', $finalConfig, 600);

            // Optimistically set running flag to avoid race condition with the background process startup
            // This ensures the UI immediately shows "Running" even if the command takes a second to boot.
            \Illuminate\Support\Facades\Cache::put('seo_optimization_running', true, 600);

            // Run artisan command in background using Symfony Process
            // 'nohup' + '&' ensures it keeps running after request ends.
            // Using absolute path to artisan usually best, but simple php artisan might work if cwd is correct.
            $basePath = base_path();
            // nohup + redirection of stdin/stdout/stderr + & is the gold standard for detaching
            $php = PHP_BINARY;
            $command = "cd {$basePath} && nohup {$php} artisan seo:optimize < /dev/null > /dev/null 2>&1 &";

            pclose(popen($command, 'r'));

            return redirect()->back()->with('success', 'Automation triggered in background with updated settings. Check logs for progress.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Failed to trigger automation: '.$e->getMessage());
        }
    }

    public function stopAutomation()
    {
        \Illuminate\Support\Facades\Cache::put('seo_abort_signal', true, 60);

        return redirect()->back()->with('success', 'Stopping optimization...');
    }

    public function logs()
    {
        $logPath = storage_path('logs/seo_conversation.log');
        if (! file_exists($logPath)) {
            return 'Waiting for logs...';
        }

        return file_get_contents($logPath);
    }
}
