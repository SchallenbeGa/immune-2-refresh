<?php

namespace App\Http\Controllers\Api;

use App\Domains\Intelligence\Models\SceneAgent;
use App\Http\Controllers\Controller;
use App\Services\EvolutionService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SceneController extends Controller
{
    /**
     * Get all scene agents.
     */
    public function index()
    {
        return response()->json([
            'agents' => SceneAgent::all(),
            'triggers' => \App\Domains\Intelligence\Models\SceneTrigger::all(),
            'objects' => \App\Domains\Intelligence\Models\SceneObject::all(),
        ]);
    }

    /**
     * Get recent scene messages for chat log display.
     * GET /api/scene/messages
     */
    public function getSceneMessages()
    {
        // Get recent chat messages - include both user messages and AI responses
        $messages = \App\Domains\Intelligence\Models\ChatMessage::query()
            ->where(function ($q) {
                $q->whereNotNull('response')
                    ->where('response', '!=', '')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('user_query')
                            ->where('user_query', '!=', '');
                    });
            })
            ->orderBy('created_at', 'asc')
            ->take(100)
            ->get()
            ->flatMap(function ($msg) {
                $entries = [];

                // Add user message if exists
                if (! empty($msg->user_query)) {
                    $entries[] = [
                        'id' => $msg->id.'_user',
                        'agent_name' => 'user',
                        'response' => $msg->user_query,
                        'user_query' => $msg->user_query,
                        'role' => 'user',
                        'created_at' => $msg->created_at->toISOString(),
                    ];
                }

                // Add AI response if exists
                if (! empty($msg->response)) {
                    $agentName = 'bear'; // default
                    $response = $msg->response;

                    // Extract agent name from response prefix like [Bear], [Deer], [Raccoon]
                    if (preg_match('/^\[(\w+)\]\s*/', $response, $matches)) {
                        $agentName = strtolower($matches[1]);
                        $response = preg_replace('/^\[(\w+)\]\s*/', '', $response);
                    }

                    $entries[] = [
                        'id' => $msg->id.'_ai',
                        'agent_name' => $agentName,
                        'response' => $response,
                        'user_query' => null,
                        'role' => 'assistant',
                        'created_at' => $msg->created_at->addSecond()->toISOString(), // Slightly after user message
                    ];
                }

                return $entries;
            });

        return response()->json([
            'success' => true,
            'messages' => $messages,
        ]);
    }

    /**
     * Run one evolution tick for all agents.
     */
    public function tick(EvolutionService $evolution)
    {
        $results = $evolution->tick();

        // Persist experiment stats
        $stats = \App\Domains\Platform\Models\ExperimentStats::getDefault();
        $stats->incrementStat('total_ticks');

        // Check for autonomous conversation
        if (isset($results['autonomous_conversation'])) {
            $stats->incrementStat('total_conversations');
        }

        // Refresh to get latest values
        $stats->refresh();

        return response()->json([
            'success' => true,
            'results' => $results,
            'stats' => $this->_collectStats($stats),
        ]);
    }

    /**
     * Helper to collect formatted stats
     */
    private function _collectStats($stats)
    {
        $agents = SceneAgent::all();

        // Calculate average mood
        $totalHappiness = 0;
        $agentCount = 0;
        foreach ($agents as $agent) {
            $mood = $agent->config['mood'] ?? [];
            if (isset($mood['happiness'])) {
                $totalHappiness += $mood['happiness'];
                $agentCount++;
            }
        }
        $avgMood = $agentCount > 0 ? round($totalHappiness / $agentCount) : 50;

        return [
            'started_at' => $stats->started_at->toIso8601String(),
            'duration_formatted' => $stats->getFormattedDuration(),
            'duration_seconds' => $stats->getDurationSeconds(),
            'total_ticks' => $stats->total_ticks,
            'total_conversations' => $stats->total_conversations,
            'total_news_events' => $stats->total_news_events,
            'avg_mood' => $avgMood,
            'agent_count' => $agents->count(),
        ];
    }

    /**
     * Get experiment stats summary.
     * GET /api/scene/experiment/stats
     */
    public function getExperimentStats()
    {
        $stats = \App\Domains\Platform\Models\ExperimentStats::getDefault();

        return response()->json([
            'success' => true,
            'stats' => $this->_collectStats($stats),
        ]);
    }

    /**
     * Update a specific agent's position or state.
     */
    public function updateAgent(Request $request, SceneAgent $agent)
    {
        $data = $request->validate([
            'position' => 'sometimes|array',
            'position.x' => 'sometimes|numeric',
            'position.y' => 'sometimes|numeric',
            'position.z' => 'sometimes|numeric',
            'config' => 'sometimes|array',
        ]);

        if (isset($data['position'])) {
            $agent->position = $data['position'];
        }

        if (isset($data['config'])) {
            // Merge config to preserve existing values
            $agent->config = array_merge($agent->config ?? [], $data['config']);
        }

        $agent->save();

        return response()->json([
            'success' => true,
            'agent' => $agent->fresh(),
        ]);
    }

    /**
     * Trigger the News Injector workflow to inject world events.
     * This can be called manually or via a scheduler.
     */
    public function injectNews(Request $request)
    {
        $workflow = \App\Domains\Intelligence\Models\Workflow::where('name', 'news_injector')->first();

        if (! $workflow) {
            return response()->json([
                'success' => false,
                'error' => 'News Injector workflow not found. Run: php artisan db:seed --class=NewsInjectorWorkflowSeeder',
            ], 404);
        }

        // Fetch the latest news article (assuming generated by artisan articles:generate-news)
        $latestArticle = \App\Domains\Publishing\Models\Article::with('translations')
            ->where('is_public', true)
            ->latest()
            ->first();

        $newsContent = 'No news today.';
        $newsHeadline = 'Quiet day.';

        if ($latestArticle) {
            // Get English translation or fallback
            $translation = $latestArticle->translations->where('lang', 'en')->first()
                ?? $latestArticle->translations->first();

            if ($translation) {
                $newsHeadline = $translation->title;
                $newsContent = $translation->title."\n".Str::limit($translation->description, 200);
            }
        }

        return response()->json([
            'success' => true,
            'workflow_id' => $workflow->id,
            'news' => [
                'headline' => $newsHeadline,
                'content' => $newsContent,
            ],
            'message' => 'News Injector ready.',
        ]);
    }

    /**
     * Record an interaction between agents.
     * POST /api/scene/agents/{agent}/interact
     */
    public function recordInteraction(Request $request, SceneAgent $agent, EvolutionService $evolution)
    {
        $data = $request->validate([
            'with_agent' => 'required|string',
            'topic' => 'required|string|max:100',
            'summary' => 'required|string|max:500',
        ]);

        $result = $evolution->recordInteraction(
            $agent,
            $data['with_agent'],
            $data['topic'],
            $data['summary']
        );

        return response()->json([
            'success' => true,
            'interaction' => $result,
        ]);
    }

    /**
     * Get memory context for an agent (for AI prompts).
     * GET /api/scene/agents/{agent}/memory
     */
    public function getMemoryContext(SceneAgent $agent, EvolutionService $evolution)
    {
        $context = $evolution->getMemoryContext($agent);
        $relationships = $evolution->getRelationships($agent);

        return response()->json([
            'success' => true,
            'agent' => $agent->name,
            'memory_context' => $context,
            'relationships' => $relationships,
        ]);
    }

    /**
     * Learn a fact (store in agent memory).
     * POST /api/scene/agents/{agent}/learn
     */
    public function learnFact(Request $request, SceneAgent $agent, EvolutionService $evolution)
    {
        $data = $request->validate([
            'fact' => 'required|string|max:200',
        ]);

        $evolution->learnFact($agent, $data['fact']);

        return response()->json([
            'success' => true,
            'agent' => $agent->name,
            'learned' => $data['fact'],
        ]);
    }

    /**
     * Get all relationships for visualization.
     * GET /api/scene/relationships
     */
    public function getAllRelationships()
    {
        $agents = SceneAgent::all();
        $network = [];

        foreach ($agents as $agent) {
            $relationships = $agent->config['relationships'] ?? [];
            $network[$agent->type] = [
                'name' => $agent->name,
                'relationships' => $relationships,
            ];
        }

        return response()->json([
            'success' => true,
            'network' => $network,
        ]);
    }

    /**
     * Get agent timeline (event history).
     * GET /api/scene/agents/{agent}/timeline
     */
    public function getTimeline(SceneAgent $agent, EvolutionService $evolution)
    {
        return response()->json([
            'success' => true,
            'agent' => $agent->name,
            'timeline' => $evolution->getTimeline($agent),
        ]);
    }

    /**
     * Get full evolution report for all agents.
     * GET /api/scene/evolution/report
     */
    public function getEvolutionReport(EvolutionService $evolution)
    {
        $agents = SceneAgent::all();
        $report = [];

        foreach ($agents as $agent) {
            $report[$agent->type] = [
                'name' => $agent->name,
                'dna' => $evolution->getDNA($agent),
                'stats' => $evolution->getStats($agent),
                'mood' => $evolution->getMood($agent),
                'relationships' => $evolution->getRelationships($agent),
                'timeline_count' => count($evolution->getTimeline($agent)),
                'recent_events' => array_slice($evolution->getTimeline($agent), -10),
            ];
        }

        return response()->json([
            'success' => true,
            'report' => $report,
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
