<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AgentBuilderController extends Controller
{
    public function index($websiteId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        // Pass the saved workflow to the view (as a JSON string or null)
        $initialState = $website->agent_workflow;

        $tasks = \App\Domains\Intelligence\Models\AiRequest::where('type', 'agent_workflow_execution')
            ->latest()
            ->take(20)
            ->get()
            ->filter(function ($task) use ($websiteId) {
                // We have to filter in PHP because the website_id is inside the JSON prompt
                // Optimization: In a real app, we should add website_id column to AiRequest
                $data = json_decode($task->prompt, true);

                return isset($data['website_id']) && $data['website_id'] == $websiteId;
            });

        return view('workflows.editor', compact('website', 'initialState', 'tasks') + ['workflow' => null]);
    }

    public function save(Request $request, $websiteId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $request->validate([
            'workflow' => 'required|array', // or json
        ]);

        $website->agent_workflow = $request->input('workflow');
        $website->save();

        return response()->json(['success' => true]);
    }

    public function run(Request $request, $websiteId)
    {
        $website = Website::findOrFail($websiteId);
        $this->authorizeUser($website);

        $request->validate([
            'workflow' => 'required|array',
        ]);

        // Create a background task for the Python worker
        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::create([
            'type' => 'agent_workflow_execution',
            'prompt' => json_encode([
                'website_id' => $websiteId,
                'workflow' => $request->input('workflow'),
            ]),
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Workflow queued for execution',
            'req_id' => $aiRequest->id,
        ]);
    }

    public function createArticle(Request $request, $websiteId)
    {
        $request->validate([
            'title' => 'required|string',
            'content' => 'required|string',
            'status' => 'nullable|string', // draft, published
            'locale' => 'nullable|string|size:2',
            'description' => 'nullable|string|max:255',
            'tags' => 'nullable|array',
            'tags.*' => 'string|max:50',
            // Support for multiple translations
            'translations' => 'nullable|array',
            'translations.*.lang' => 'required|string|size:2',
            'translations.*.title' => 'required|string',
            'translations.*.content' => 'required|string',
            'translations.*.description' => 'nullable|string|max:255',
        ]);

        $status = $request->input('status', 'draft');
        $locale = $request->input('locale', \App::getLocale());
        $description = $request->input('description', '');
        $tags = $request->input('tags', []);

        // Find user (owner of website or first admin)
        if ($websiteId === 'platform') {
            $this->authorizeAdmin();
            $user = \App\Domains\Identity\Models\User::where('role', '>=', 3)->first() ?? \App\Domains\Identity\Models\User::first();
        } else {
            $website = Website::findOrFail($websiteId);
            $this->authorizeUser($website);
            $user = $website->user ?? \App\Domains\Identity\Models\User::first(); // Fallback
        }

        // Create Article
        $article = \App\Domains\Publishing\Models\Article::create([
            'user_id' => $user->id,
            'is_public' => $status === 'published',
            'type' => 'post',
            // 'website_id' => $websiteId // If articles belong to websites directly
        ]);

        // Attach tags if provided
        if (!empty($tags) && is_array($tags)) {
            $article->attachTags($tags);
        }

        // Check if we have multiple translations
        $translations = $request->input('translations');

        if ($translations && is_array($translations) && count($translations) > 0) {
            // Multi-language mode: create translations for all provided languages
            foreach ($translations as $translation) {
                $lang = $translation['lang'];
                $title = $translation['title'];
                $rawContent = $translation['content'];
                $transDescription = $translation['description'] ?? $description;

                // Process content to ensure it matches the Block structure
                $blocks = [];
                $decoded = json_decode($rawContent, true);

                $isJson = (json_last_error() === JSON_ERROR_NONE && is_array($decoded));
                $isSingleBlock = $isJson && isset($decoded['type']);
                $isListOfBlocks = $isJson && isset($decoded[0]) && is_array($decoded[0]) && isset($decoded[0]['type']);

                if ($isSingleBlock) {
                    $blocks = [$decoded];
                    $finalContent = json_encode($blocks);
                } elseif ($isListOfBlocks) {
                    $blocks = $decoded;
                    $finalContent = $rawContent;
                } else {
                    // It's raw text or unstructured JSON data, wrap it in a paragraph block
                    $blocks = [
                        [
                            'type' => \App\Enums\BlockType::PARAGRAPH->value,
                            'content' => $rawContent,
                        ],
                    ];
                    $finalContent = json_encode($blocks, JSON_UNESCAPED_UNICODE);
                }

                // Create Translation for this language
                $article->translations()->create([
                    'lang' => $lang,
                    'title' => $title,
                    'content' => $finalContent,
                    'slug' => \Illuminate\Support\Str::slug($title) . '-' . $lang . '-' . uniqid(),
                    'excerpt' => \Illuminate\Support\Str::limit(strip_tags($rawContent), 150),
                    'description' => $transDescription,
                    'body' => view('articles.builder', ['blocks' => $blocks])->render(),
                ]);
            }
        } else {
            // Legacy single-locale mode: create one translation
            $rawContent = $request->input('content');
            $blocks = [];

            // Try to decode as JSON first
            $decoded = json_decode($rawContent, true);

            $isJson = (json_last_error() === JSON_ERROR_NONE && is_array($decoded));
            $isSingleBlock = $isJson && isset($decoded['type']);
            $isListOfBlocks = $isJson && isset($decoded[0]) && is_array($decoded[0]) && isset($decoded[0]['type']);

            if ($isSingleBlock) {
                $blocks = [$decoded];
                $finalContent = json_encode($blocks);
            } elseif ($isListOfBlocks) {
                $blocks = $decoded;
                $finalContent = $rawContent;
            } else {
                // It's raw text or unstructured JSON data, wrap it in a paragraph block
                $blocks = [
                    [
                        'type' => \App\Enums\BlockType::PARAGRAPH->value,
                        'content' => $rawContent,
                    ],
                ];
                $finalContent = json_encode($blocks, JSON_UNESCAPED_UNICODE);
            }

            // Create Translation (Title/Content)
            $article->translations()->create([
                'lang' => $locale,
                'title' => $request->input('title'),
                'content' => $finalContent,
                'slug' => \Illuminate\Support\Str::slug($request->input('title')) . '-' . uniqid(),
                'excerpt' => \Illuminate\Support\Str::limit(strip_tags($rawContent), 150),
                'description' => $description,
                'body' => view('articles.builder', ['blocks' => $blocks])->render(), // Render HTML for SEO/fallback
            ]);
        }

        return response()->json([
            'success' => true,
            'article_id' => $article->id,
            'url' => route('article.show', $article->id),
        ]);
    }

    public function node_settings($websiteId, $nodeId)
    {
        if ($websiteId !== 'platform') {
            $website = Website::findOrFail($websiteId);
            $this->authorizeUser($website);
        } else {
            $this->authorizeAdmin();
        }

        // Placeholder for returning settings HTML
        return view('agent.partials.node_settings', compact('nodeId'));
    }

    // ==========================================
    // Platform Agent Methods
    // ==========================================

    public function platformIndex()
    {
        $this->authorizeAdmin();

        // Create a dummy website object to satisfy the view
        $website = new \stdClass;
        $website->id = 'platform';
        $website->name = 'Immune Platform';
        $website->domain = config('app.url');

        $json = \App\Domains\Publishing\Models\SiteSetting::val('agent_workflow_platform');
        $initialState = $json ? json_decode($json, true) : null;

        // Fetch recent workflow executions for platform
        $tasks = \App\Domains\Intelligence\Models\AiRequest::where('type', 'agent_workflow_execution')
            ->latest()
            ->take(50) // Take more to find platform specific ones
            ->get()
            ->filter(function ($task) {
                $data = json_decode($task->prompt, true);

                return isset($data['website_id']) && $data['website_id'] == 'platform';
            });

        return view('workflows.editor', compact('website', 'initialState', 'tasks') + ['workflow' => null]);
    }

    public function platformSave(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'workflow' => 'required|array',
        ]);

        \App\Domains\Publishing\Models\SiteSetting::put('agent_workflow_platform', json_encode($request->input('workflow')), 'json');

        return response()->json(['success' => true]);
    }

    public function platformRun(Request $request)
    {
        $this->authorizeAdmin();

        $request->validate([
            'workflow' => 'required|array',
        ]);

        // Create a background task for the Python worker
        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::create([
            'type' => 'agent_workflow_execution',
            'prompt' => json_encode([
                'website_id' => 'platform',
                'workflow' => $request->input('workflow'),
            ]),
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Platform Workflow queued for execution',
            'req_id' => $aiRequest->id,
        ]);
    }

    /**
     * Get execution status for a workflow run (for polling)
     */
    public function executionStatus($websiteId, $requestId)
    {
        if ($websiteId !== 'platform') {
            $website = Website::findOrFail($websiteId);
            $this->authorizeUser($website);
        } else {
            $this->authorizeAdmin();
        }

        return $this->getExecutionStatusResponse($requestId);
    }

    /**
     * Get execution status for platform workflow run
     */
    public function platformExecutionStatus($requestId)
    {
        $this->authorizeAdmin();

        return $this->getExecutionStatusResponse($requestId);
    }

    /**
     * Shared logic to build execution status response
     */
    private function getExecutionStatusResponse($requestId)
    {
        $aiRequest = \App\Domains\Intelligence\Models\AiRequest::find($requestId);

        if (!$aiRequest) {
            return response()->json([
                'error' => 'Execution not found',
                'status' => 'not_found',
            ], 404);
        }

        // Parse result for node statuses and logs
        $result = $aiRequest->result ?? [];
        $nodeStatuses = $result['node_statuses'] ?? [];
        $currentNode = $result['current_node'] ?? null;
        $logs = $result['logs'] ?? [];

        return response()->json([
            'status' => $aiRequest->status,
            'current_node' => $currentNode,
            'node_statuses' => $nodeStatuses,
            'logs' => $logs,
            'updated_at' => $aiRequest->updated_at?->toISOString(),
        ]);
    }

    protected function authorizeUser(Website $website): void
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }
    }

    protected function authorizeAdmin(): void
    {
        if (Auth::user()->role !== 3) {
            abort(403);
        }
    }
}
