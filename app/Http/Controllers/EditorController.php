<?php

namespace App\Http\Controllers;

use App\Enums\BlockType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\ComponentAttributeBag;

class EditorController extends Controller
{
    public function create()
    {
        return view('editor.create', $this->getEditorData());
    }

    public function createEasy()
    {
        $data = $this->getEditorData();

        // If notebook_id is passed, set it as active
        if (request()->has('notebook')) {
            $data['active_notebook_id'] = request()->get('notebook');
        }

        return view('editor.createEasy', array_merge($data, ['navbar_active' => 'easy_editor']));
    }

    public function edit(\App\Domains\Publishing\Models\Article $article)
    {
        return view('editor.edit', array_merge($this->getEditorData(), compact('article')));
    }

    public function editEasy(\App\Domains\Publishing\Models\Article $article)
    {
        return view('editor.editEasy', array_merge($this->getEditorData(), compact('article'), ['navbar_active' => 'easy_editor']));
    }

    private function getEditorData()
    {
        $userId = auth()->id();

        return [
            'notebooks' => \App\Domains\Publishing\Models\Notebook::where('user_id', $userId)->with('sections.articles')->get(),
            'orphanArticles' => \App\Domains\Publishing\Models\Article::where('user_id', $userId)->whereNull('section_id')->get(),
            'trashedArticles' => \App\Domains\Publishing\Models\Article::where('user_id', $userId)->onlyTrashed()->get(),
        ];
    }

    public function renderBlock(Request $request, $articleId = null)
    {
        \Log::info('EditorController@renderBlock hit.', ['data' => $request->all(), 'articleId' => $articleId]);

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'type' => 'required|string',
            'props' => 'array',
        ]);

        if ($validator->fails()) {
            \Log::warning('RenderBlock validation failed', $validator->errors()->toArray());

            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();

        $type = $validated['type'];
        $props = $validated['props'] ?? [];

        // Security: Ensure the type exists in our Allowed Enum
        if (! BlockType::tryFrom($type)) {
            return response()->json(['error' => 'Invalid block type'], 400);
        }

        // Render the component dynamically
        // We wrap it in the x-dynamic-component just like the builder does
        $html = Blade::render(
            '<x-dynamic-component :component="\'blocks.\' . $type" :attributes="$attributes" />',
            [
                'type' => $type,
                'attributes' => new ComponentAttributeBag($props),
            ]
        );

        return response()->json(['html' => $html]);
    }

    public function save(Request $request)
    {
        // Debug: log auth status
        \Log::info('EditorController@save hit.', ['user' => auth()->id(), 'data' => $request->all()]);

        if (! auth()->check()) {
            return response()->json(['error' => 'Authentication required'], 401);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'article_id' => 'required|integer',
            'blocks' => 'required|array',
            'lang' => 'required|string|size:2',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $articleId = $validated['article_id'];
        $blocks = $validated['blocks'];
        $lang = $validated['lang'];

        try {
            // Find or Create the translation
            $translation = \App\Domains\Publishing\Models\ArticleTranslation::firstOrNew([
                'article_id' => $articleId,
                'lang' => $lang,
            ]);

            if (! $translation->exists) {
                // Set defaults for new translation
                $article = \App\Domains\Publishing\Models\Article::find($articleId);
                $originalTrans = $article->translations()->first(); // Try to get any existing one for title

                $translation->title = $originalTrans ? $originalTrans->title." ($lang)" : "Untitled ($lang)";
                $translation->slug = ($originalTrans ? $originalTrans->slug : 'article-'.$articleId).'-'.$lang;
                $translation->description = '';
            }

            // 1. Save Source JSON
            $translation->content = json_encode($blocks);

            // 2. Render Static HTML (Cache for Frontend)
            try {
                $html = view('articles.builder', ['blocks' => $blocks])->render();
                $translation->body = $html;
            } catch (\Exception $e) {
                \Log::error('View render failed: '.$e->getMessage());

                return response()->json(['error' => 'Failed to render article HTML: '.$e->getMessage()], 500);
            }

            $translation->save();

            // Trigger Translation Workflow for all supported languages
            $supportedLangs = ['en', 'fr', 'es', 'de', 'it'];
            $targetLangs = array_filter($supportedLangs, fn($l) => $l !== $lang);

            $workflow = \App\Domains\Intelligence\Models\Workflow::where('name', 'Translate Article')->first();

            if ($workflow && !empty($targetLangs)) {
                $contentHtml = $translation->body ?? view('articles.builder', ['blocks' => $blocks])->render();
                
                // We'll queue one request that translates to all target languages
                // The workflow handles multiple target langs as a comma-separated string
                $targetLangsStr = implode(',', $targetLangs);

                $workflowData = $workflow->schema;
                $workflowData['id'] = $workflow->id;

                \App\Domains\Intelligence\Models\AiRequest::create([
                    'type' => 'agent_workflow_execution',
                    'prompt' => [
                        'website_id' => null,
                        'workflow' => $workflowData,
                        'input_overrides' => [
                            'article_id' => $articleId,
                            'source_lang' => $lang,
                            'target_lang' => $targetLangsStr,
                            'content' => json_encode($blocks),
                            'title' => $translation->title,
                        ],
                    ],
                    'status' => 'pending',
                ]);
            }

            return response()->json([
                'message' => 'Article saved successfully',
                'preview_url' => route('article.show', $translation->slug),
            ]);

        } catch (\Exception $e) {
            \Log::error('Save Exception: '.$e->getMessage());

            return response()->json(['error' => 'Server Error: '.$e->getMessage()], 500);
        }
    }

    public function updateMeta(Request $request)
    {
        if (! auth()->check()) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'article_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255', // Add unique check if needed
            'description' => 'nullable|string',
            'is_public' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $article = \App\Domains\Publishing\Models\Article::findOrFail($validated['article_id']);

        $article->update([
            'slug' => $validated['slug'],
            'is_public' => $validated['is_public'] ?? false,
        ]);

        // Update Translation Title/Desc (assuming default lang 'en' or from context? defaulting to finding one matching article)
        // For now, update the main translation or passed lang.
        // The frontend doesn't pass lang for meta yet? Let's assume current one or update main.
        // Ideally we should pass 'lang' here too.

        $translation = \App\Domains\Publishing\Models\ArticleTranslation::where('article_id', $article->id)->first();
        if ($translation) {
            $translation->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? '',
                'slug' => $validated['slug'],
            ]);
        }

        return response()->json(['message' => 'Metadata updated']);
    }

    /**
     * Parse HTML content into Visual Editor blocks and return rendered HTML.
     * Used for Live Sync from CKEditor to Visual Editor.
     */
    public function parseHtml(Request $request)
    {
        $request->validate([
            'html' => 'nullable|string',
        ]);

        $html = $request->input('html') ?? '';

        $parser = new \App\Services\BlockParser;
        $blocks = $parser->parse($html);

        // Render the blocks using the same component as the editor
        // We use the Blade component x-block-renderer manually
        $renderedHtml = \Illuminate\Support\Facades\Blade::render(
            '<x-block-renderer :blocks="$blocks" />',
            ['blocks' => $blocks]
        );

        return response()->json([
            'html' => $renderedHtml,
            'blocks' => $blocks, // Useful for debugging or advanced clients usage
        ]);
    }

    /**
     * Render a list of blocks to full HTML.
     * Used for Live Sync from Visual Editor to CKEditor.
     */
    public function renderFull(Request $request)
    {
        $request->validate([
            'blocks' => 'required|array',
        ]);

        $blocks = $request->input('blocks');

        // Render to HTML
        $html = \Illuminate\Support\Facades\Blade::render(
            '<x-block-renderer :blocks="$blocks" />',
            ['blocks' => $blocks]
        );

        return response()->json(['html' => $html]);
    }
}
