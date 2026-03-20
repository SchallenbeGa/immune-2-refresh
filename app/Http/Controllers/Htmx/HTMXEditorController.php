<?php

namespace App\Http\Controllers\HTMX;

use App\Domains\Intelligence\Models\Conversation;
use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\Notebook;
use App\Domains\Publishing\Models\Section;
use App\Http\Controllers\Controller;
use App\Http\Requests\EditorStoreArticleRequest;
use App\Support\Helpers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class HTMXEditorController extends Controller
{
    public function create()
    {
        $this->authorizeEditorAccess();
        $this->ensureConversationExists();

        $notebooks = Notebook::with('sections.articles')
            ->where('user_id', auth()->id())
            ->get();

        $orphanArticles = Article::where('user_id', auth()->id())
            ->whereNull('section_id')
            ->get();

        $trashedArticles = Article::onlyTrashed()
            ->where('user_id', auth()->id())
            ->get();

        return view('editor.partials.form', compact('notebooks', 'orphanArticles', 'trashedArticles'))
            ->with([
                'navbar_active' => 'easy_editor',
                'page_title' => text('editor_page_title', 'editor —'),
            ]);
    }

    public function createEasy()
    {
        if (auth()->check()) {
            $this->authorizeEditorAccess();
            $this->ensureConversationExists();
        }

        $userId = auth()->id();

        if ($userId) {
            if (!Notebook::where('user_id', $userId)->exists()) {
                Notebook::create([
                    'user_id' => $userId,
                    'name' => 'my first notebook',
                ]);
            }
            $notebooks = Notebook::with([
                'sections' => function ($q) {
                    $q->orderBy('position');
                },
                'sections.articles' => function ($q) {
                    $q->orderBy('position');
                },
            ])
                ->where('user_id', $userId)
                ->orderBy('position')
                ->get();
            $orphanArticles = Article::where('user_id', $userId)
                ->whereNull('section_id')
                ->get();
            $trashedArticles = Article::onlyTrashed()
                ->where('user_id', $userId)
                ->get();
        } else {
            $notebooks = collect();
            $orphanArticles = collect();
            $trashedArticles = collect();
        }

        // Generate API token for WebSocket authentication
        $apiToken = Auth::check() ? Auth::user()->createToken('editor-chat')->plainTextToken : null;

        return view('editor.partials.form_easy', [
            'notebooks' => $notebooks,
            'orphanArticles' => $orphanArticles,
            'trashedArticles' => $trashedArticles,
            'apiToken' => $apiToken,
        ])
            . view('components.navbar', ['navbar_active' => 'easy_editor'])
            . view('components.htmx.head', [
                'page_title' => text('editor_page_title', 'editor —'),
            ]);
    }

    public function store(EditorStoreArticleRequest $request)
    {
        if (auth()->check()) {
            $this->authorizeEditorAccess();
        }

        $validated = $request->validated();

        $slug = Str::slug($validated['title']);
        $originalSlug = $slug;
        $counter = 1;

        // Create the article itself
        $article = Article::create([
            'user_id' => auth()->id(),
            'is_public' => $validated['is_public'] ?? false,
            'section_id' => $validated['section_id'] ?? null,
        ]);

        // Create the translation for the current language
        $lang = $validated['lang'] ?? app()->getLocale();
        $bodyContent = $validated['content'] ?? '';
        $parser = new \App\Services\BlockParser;
        $blocks = $parser->parse($bodyContent);
        $jsonBlocks = json_encode($blocks);

        $article->translations()->create([
            'slug' => $slug,
            'lang' => $lang,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'body' => $bodyContent,
            'content' => $jsonBlocks, 
        ]);

        // Trigger Translation Workflow
        $supportedLangs = ['en', 'fr', 'es', 'de', 'it'];
        $targetLangs = array_filter($supportedLangs, fn($l) => $l !== $lang);
        $workflow = \App\Domains\Intelligence\Models\Workflow::where('name', 'Translate Article')->first();

        if ($workflow && !empty($targetLangs)) {
            $targetLangsStr = implode(',', $targetLangs);
            $workflowData = $workflow->schema;
            $workflowData['id'] = $workflow->id;

            \App\Domains\Intelligence\Models\AiRequest::create([
                'type' => 'agent_workflow_execution',
                'prompt' => [
                    'website_id' => null,
                    'workflow' => $workflowData,
                    'input_overrides' => [
                        'article_id' => $article->id,
                        'source_lang' => $lang,
                        'target_lang' => $targetLangsStr,
                        'content' => $jsonBlocks,
                        'title' => $validated['title'],
                    ],
                ],
                'status' => 'pending',
            ]);
        }

        return response()->view('components.form-success-message', [
            'message' => text('article_saved', 'article saved'),
        ])
            ->withHeaders([
                'HX-Reswap' => 'innerHTML show:top',
                'HX-Retarget' => '#editor-form-message',
                'HX-Redirect' => route('editor.easy.edit', $slug),
            ]);
    }

    public function edit(Article $article)
    {
        $this->authorizeEditorAccess();
        $article->body = $this->convertIframeToOembed($article->body);

        $notebooks = Notebook::with('sections.articles')
            ->where('user_id', auth()->id())
            ->get();

        $orphanArticles = Article::where('user_id', auth()->id())
            ->whereNull('section_id')
            ->get();

        $trashedArticles = Article::onlyTrashed()
            ->where('user_id', auth()->id())
            ->get();

        return view('editor.partials.form', compact('article', 'notebooks', 'orphanArticles', 'trashedArticles'))
            ->with([
                'navbar_active' => 'easy_editor',
                'page_title' => text('editor_page_title', 'editor —'),
            ]);
    }

    public function editEasy(Article $article)
    {
        if (auth()->check()) {
            $this->authorizeEditorAccess();
        }

        if (auth()->check()) {
            $notebooks = Notebook::with([
                'sections' => function ($q) {
                    $q->orderBy('position');
                },
                'sections.articles' => function ($q) {
                    $q->orderBy('position');
                },
            ])
                ->where('user_id', auth()->id())
                ->orderBy('position')
                ->get();
            $orphanArticles = Article::where('user_id', auth()->id())
                ->whereNull('section_id')
                ->get();
            $trashedArticles = Article::onlyTrashed()
                ->where('user_id', auth()->id())
                ->get();
        } else {
            $notebooks = collect();
            $orphanArticles = collect();
            $trashedArticles = collect();
        }

        // Generate API token for WebSocket authentication
        $apiToken = Auth::check() ? Auth::user()->createToken('editor-chat')->plainTextToken : null;

        return view('editor.partials.form_easy', compact('article', 'notebooks', 'orphanArticles', 'trashedArticles', 'apiToken'))
            ->with([
                'navbar_active' => 'easy_editor',
                'page_title' => text('editor_page_title', 'editor —'),
            ]);
    }

    public function restoreArticle($id)
    {
        $this->authorizeEditorAccess();
        $article = Article::onlyTrashed()
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        $article->restore();

        return $this->sidebar();
    }

    public function reorderNotebook(Request $request)
    {
        $order = is_array($request->order) ? $request->order : explode(',', $request->order);

        foreach ($order as $index => $id) {
            Notebook::where('id', $id)->update(['position' => $index]);
        }

        return $this->sidebar();
    }

    public function reorderSection(Request $request)
    {
        $order = is_array($request->order) ? $request->order : explode(',', $request->order);

        foreach ($order as $index => $id) {
            Section::where('id', $id)->update(['position' => $index]);
        }

        return $this->sidebar();
    }

    public function reorderArticle(Request $request)
    {
        $order = is_array($request->order) ? $request->order : explode(',', $request->order);
        $movedId = $request->moved_id;
        $parent = $request->parent === 'null' || $request->parent === '' ? null : $request->parent;

        if ($movedId) {
            Article::where('id', $movedId)->update(['section_id' => $parent]);
        }
        foreach ($order as $index => $id) {
            Article::where('id', $id)->update(['position' => $index]);
        }

        return $this->sidebar();
    }

    public function forceDeleteArticle($id)
    {
        $this->authorizeEditorAccess();
        $article = Article::onlyTrashed()
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        $article->forceDelete();

        return $this->sidebar();
    }

    public function update(EditorStoreArticleRequest $request, Article $article)
    {
        $this->authorizeEditorAccess();
        $validated = $request->validated();
        $lang = $validated['lang'] ?? app()->getLocale();

        $sectionId = $validated['section_id'] ?? $article->section_id;
        if ($sectionId === '' || $sectionId === 'null' || $sectionId === 1) {
            $sectionId = null;
        }
        $newSlug = Str::slug($validated['slug'] ?: $validated['title']);

        // 🔹 1. Update the main article (global fields)
        $article->update([
            'is_public' => $validated['is_public'] ?? $article->is_public,
            'section_id' => $sectionId,
        ]);

        // 🔹 2. Update or create the language-specific translation
        $translation = $article->translations()->where('lang', $lang)->first();

        $bodyContent = $validated['content'] ?? '';

        // Parse HTML to Structure (Synchronization)
        $parser = new \App\Services\BlockParser;
        $blocks = $parser->parse($bodyContent);
        $jsonBlocks = json_encode($blocks);

        if ($translation) {
            $oldSlug = $translation->slug;

            $translation->update([
                'slug' => $validated['slug'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'body' => $bodyContent,
                'content' => $jsonBlocks, // Sync JSON
            ]);
        } else {
            $translation = $article->translations()->create([
                'lang' => $lang,
                'slug' => $validated['slug'],
                'title' => $validated['title'],
                'description' => $validated['description'],
                'body' => $bodyContent,
                'content' => $jsonBlocks, // Sync JSON
            ]);

            $oldSlug = null;
        }

        // 🔹 3. Trigger Translation Workflow
        $supportedLangs = ['en', 'fr', 'es', 'de', 'it'];
        $targetLangs = array_filter($supportedLangs, fn($l) => $l !== $lang);
        $workflow = \App\Domains\Intelligence\Models\Workflow::where('name', 'Translate Article')->first();

        if ($workflow && !empty($targetLangs)) {
            $targetLangsStr = implode(',', $targetLangs);
            $workflowData = $workflow->schema;
            $workflowData['id'] = $workflow->id;

            \App\Domains\Intelligence\Models\AiRequest::create([
                'type' => 'agent_workflow_execution',
                'prompt' => [
                    'website_id' => null,
                    'workflow' => $workflowData,
                    'input_overrides' => [
                        'article_id' => $article->id,
                        'source_lang' => $lang,
                        'target_lang' => $targetLangsStr,
                        'content' => $jsonBlocks,
                        'title' => $validated['title'],
                    ],
                ],
                'status' => 'pending',
            ]);
        }

        // 🔹 4. Response
        $response = response()->view('components.form-success-message', [
            'message' => text('success_update_msg'),
        ])->withHeaders([
                    'HX-Reswap' => 'innerHTML show:top',
                    'HX-Retarget' => '#editor-form-message',
                ]);

        // If slug changed, redirect to the new URL for this language
        if ($oldSlug !== $newSlug) {
            $response->headers->set('HX-Redirect', "/editor/easy/{$newSlug}");
        }

        return $response;
    }

    /*----------------------------------------------
    | Helpers
    -----------------------------------------------*/
    private function authorizeEditorAccess(): void
    {
        if (auth()->guest()) {
            abort(Helpers::redirectToSignIn());
        }
        if (auth()->user()->role < 1) {
            abort(Helpers::redirectToHome());
        }
    }

    private function ensureConversationExists(): void
    {
        $latest = Conversation::where('user_id', Auth::id())
            ->latest('created_at')
            ->first();

        if (!$latest) {
            Conversation::create([
                'user_id' => auth()->id(),
                'title' => 'conv_' . now()->format('Y-m-d H:i'),
            ]);
        }
    }

    public function sidebar()
    {
        $notebooks = Notebook::with([
            'sections' => function ($q) {
                $q->orderBy('position');
            },
            'sections.articles' => function ($q) {
                $q->orderBy('position');
            },
        ])
            ->where('user_id', auth()->id())
            ->orderBy('position')
            ->get();

        $trashedArticles = Article::onlyTrashed()
            ->where('user_id', auth()->id())
            ->get();
        $orphanArticles = Article::where('user_id', auth()->id())
            ->whereNull('section_id')
            ->orderBy('position')
            ->get();

        return view('editor.sidebar', compact('notebooks', 'orphanArticles', 'trashedArticles'));
    }

    public function createNotebook(Request $request)
    {
        Notebook::create([
            'user_id' => auth()->id(),
            'name' => $request->input('name', 'Untitled Notebook'),
            'position' => Notebook::where('user_id', auth()->id())->max('position') + 1,
        ]);

        return $this->sidebar();
    }

    public function createSection(Request $request)
    {
        Section::create([
            'notebook_id' => $request->input('notebook_id'),
            'name' => $request->input('name', 'Untitled Section'),
            'position' => Section::where('notebook_id', $request->input('notebook_id'))->max('position') + 1,

        ]);

        return $this->sidebar();
    }

    public function createArticle(Request $request)
    {
        $title = $request->input('title', 'Untitled Article');
        $content = $request->input('content', '');
        $description = $request->input('description', '');

        $article = Article::create([
            'user_id' => auth()->id(),
            'section_id' => $request->input('section_id'),
            'position' => Article::where('user_id', auth()->id())->max('position') + 1,
        ]);

        $article->translations()->create([
            'lang' => app()->getLocale(),
            'slug' => Str::slug($title) . '-' . uniqid(),
            'title' => $title,
            'description' => $description,
            'body' => $content,
        ]);

        return $this->sidebar();
    }

    public function renameNotebook(Request $request, Notebook $notebook)
    {
        $this->authorizeEditorAccess();

        if ($request->isMethod('get')) {
            return view('editor.partials.rename_notebook', compact('notebook'));
        }

        $request->validate(['name' => 'required|string|max:255']);
        $notebook->update(['name' => $request->input('name')]);

        return view('editor.partials.notebook_span', compact('notebook'));
    }

    public function deleteNotebook(Notebook $notebook)
    {
        $this->authorizeEditorAccess();
        $notebook->delete();

        return $this->sidebar();
    }

    public function renameSection(Request $request, Section $section)
    {
        $this->authorizeEditorAccess();

        if ($request->isMethod('get')) {
            return view('editor.partials.rename_section', compact('section'));
        }

        $request->validate(['name' => 'required|string|max:255']);
        $section->update(['name' => $request->input('name')]);

        return view('editor.partials.section_span', compact('section'));
    }

    public function deleteSection(Section $section)
    {
        $this->authorizeEditorAccess();
        $section->delete();

        return $this->sidebar();
    }

    public function renameArticle(Request $request, Article $article)
    {
        $this->authorizeEditorAccess();

        if ($request->isMethod('get')) {
            return view('editor.partials.rename_article', compact('article'));
        }

        $request->validate(['title' => 'required|string|max:255']);

        $article->update([
            'title' => $request->input('title'),
            'slug' => Str::slug($request->input('title')) . '-' . uniqid(),
        ]);

        return $this->sidebar();
    }

    public function deleteArticle(Article $article)
    {
        $this->authorizeEditorAccess();
        $article->delete();

        return $this->sidebar();
    }

    private function convertIframeToOembed(?string $body): string
    {
        if ($body === null) {
            return '';
        }

        return preg_replace_callback(
            '/<iframe.*?src="([^"]+)".*?><\/iframe>/i',
            function ($matches) {
                $url = $matches[1];
                if (preg_match('/(?:youtube\.com\/embed\/|youtu\.be\/)([a-zA-Z0-9_-]+)/', $url, $idMatch)) {
                    $videoId = $idMatch[1];

                    return '<oembed url="https://www.youtube.com/watch?v=' . $videoId . '"></oembed>';
                }

                return $matches[0];
            },
            $body
        );
    }
}
