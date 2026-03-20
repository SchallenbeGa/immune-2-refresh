<?php

namespace App\Services;

use App\Domains\Intelligence\Models\SceneAgent;
use Illuminate\Support\Facades\Log;

class EvolutionService
{
    /**
     * Run one "tick" of the evolution simulation for all agents.
     * This should be called periodically (e.g., via scheduler or API).
     */
    public function tick(): array
    {
        $agents = SceneAgent::all();
        $results = [];
        $workflow = \App\Domains\Intelligence\Models\Workflow::where('name', 'Agent Evolution Protocol')->first();

        foreach ($agents as $agent) {
            if ($workflow) {
                // Create Task for slv.py to execute the Evolution Workflow
                // This moves the logic from PHP to the Python Workflow Engine
                $task = \App\Domains\Intelligence\Models\AiRequest::create([
                    'type' => 'agent_workflow_execution',
                    'status' => 'pending',
                    'prompt' => json_encode([
                        'workflow' => $workflow->toArray(),
                        'inputs' => [
                            'agent' => $agent->toArray(),
                            'agent_context' => $agent->toArray(),
                            'time_of_day' => (int) date('H'),
                            'updates' => [],
                        ],
                        'website_id' => 1,
                    ]),
                ]);
                $results[$agent->name] = ['status' => 'queued', 'task_id' => $task->id];
            } else {
                Log::warning('Agent Evolution Protocol workflow not found. Using legacy logic.');
                $results[$agent->name] = $this->evolve($agent);
            }
        }

        // Autonomous conversations: If any agent is socializing and has a target, trigger conversation
        foreach ($agents as $agent) {
            $state = $agent->config['state'] ?? [];
            $mood = $agent->config['mood'] ?? [];

            // Trigger autonomous conversation if agent is socializing OR has high curiosity
            if (($state['current_action'] ?? '') === 'socializing' || ($mood['curiosity'] ?? 0) > 80) {
                $targetAgent = $this->findBestConversationPartner($agent);
                if ($targetAgent) {
                    $results['autonomous_conversation'] = $this->triggerAgentConversation($agent, $targetAgent);
                    break; // Only one autonomous conversation per tick
                }
            }
        }

        return $results;
    }

    /**
     * Find the best conversation partner for an agent based on relationships.
     */
    private function findBestConversationPartner(SceneAgent $agent): ?SceneAgent
    {
        $relationships = $agent->config['relationships'] ?? [];
        $others = SceneAgent::where('id', '!=', $agent->id)->get();

        if ($others->isEmpty()) {
            return null;
        }

        // Weighted random: prefer agents with higher relationship scores, but also try new ones
        $weights = [];
        foreach ($others as $other) {
            $key = strtolower($other->type);
            $score = $relationships[$key]['score'] ?? 50;
            // Higher weight for moderate relationships (want to grow them)
            // Also give weight to low relationships (curiosity to meet)
            $weights[$other->id] = $score < 30 ? 70 : (100 - abs($score - 60));
        }

        // Weighted random selection
        $total = array_sum($weights);
        if ($total == 0) {
            return $others->random();
        }

        $rand = mt_rand(1, $total);
        $cumulative = 0;
        foreach ($weights as $id => $weight) {
            $cumulative += $weight;
            if ($rand <= $cumulative) {
                return $others->firstWhere('id', $id);
            }
        }

        return $others->random();
    }

    /**
     * Trigger an autonomous conversation between two agents.
     * This dispatches a workflow that makes agents talk to each other.
     */
    public function triggerAgentConversation(SceneAgent $initiator, SceneAgent $responder): array
    {
        // Generate a conversation topic based on recent events or random
        $topics = [
            'the weather today',
            'something interesting they noticed',
            'a recent memory',
            'their thoughts on the forest',
            'how they are feeling',
        ];

        // Check if initiator has recent news in memory
        $memory = $initiator->config['memory'] ?? [];
        $learnedFacts = $memory['learned_facts'] ?? [];
        if (!empty($learnedFacts)) {
            $topics[] = 'the news: "' . end($learnedFacts) . '"';
        }

        $topic = $topics[array_rand($topics)];

        // Log the conversation initiation
        $this->logTimelineEvent($initiator, 'conversation_initiated', [
            'with' => $responder->name,
            'topic' => $topic,
        ]);

        // Create a message that triggers the workflow
        $conversationId = 'auto_' . time();

        // Dispatch to slv.py via the internal API
        try {
            $response = \Illuminate\Support\Facades\Http::post(config('app.url', 'http://localhost:8000') . '/api/requests/internal', [
                'request_id' => $conversationId,
                'conversation_id' => $conversationId,
                'user_message' => "[{$initiator->name}] wants to talk to [{$responder->name}] about {$topic}",
                'workflow_id' => 3, // Tour workflow ID
                'role' => 'system',
                'agent_name' => 'system',
            ]);

            Log::info("Autonomous conversation triggered: {$initiator->name} -> {$responder->name}", [
                'topic' => $topic,
                'response' => $response->status(),
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to trigger autonomous conversation: ' . $e->getMessage());
        }

        return [
            'initiator' => $initiator->name,
            'responder' => $responder->name,
            'topic' => $topic,
            'conversation_id' => $conversationId,
        ];
    }

    /**
     * Log that an agent received news.
     * Call this when news is injected to track what info agents have.
     */
    public function logNewsReceived(SceneAgent $agent, string $newsHeadline, string $newsSummary): void
    {
        // Add to learned facts
        $this->learnFact($agent, "Heard news: {$newsHeadline}");

        // Log to timeline
        $this->logTimelineEvent($agent, 'news_received', [
            'headline' => $newsHeadline,
            'summary' => substr($newsSummary, 0, 200),
        ]);

        Log::info("Agent {$agent->name} received news: {$newsHeadline}");
    }

    /**
     * Evolve a single agent: update stats based on DNA and time.
     */
    public function evolve(SceneAgent $agent): array
    {
        $config = $agent->config ?? [];
        $stats = $config['stats'] ?? [
            'energy' => 100,
            'hunger' => 0,
            'social' => 50,
            'age' => 0,
        ];
        $dna = $config['dna'] ?? [
            'speed' => 1.0,
            'sociability' => 0.5,
            'size' => 1.0,
            'aggression' => 0.3,
        ];
        $state = $config['state'] ?? [
            'current_action' => 'idle',
            'target_id' => null,
        ];
        $mood = $config['mood'] ?? [
            'happiness' => 50,
            'stress' => 20,
            'curiosity' => 50,
        ];
        $timeline = $config['timeline'] ?? [];

        // Evolution Logic
        // 1. Age increases
        $stats['age'] += 1;

        // 2. Hunger increases (faster for larger agents)
        $stats['hunger'] = min(100, $stats['hunger'] + (2 * $dna['size']));

        // 3. Energy decreases based on speed and hunger
        $energyDrain = 1 + ($dna['speed'] * 0.5) + ($stats['hunger'] * 0.02);
        $stats['energy'] = max(0, $stats['energy'] - $energyDrain);

        // 4. Social need increases (faster for social agents)
        $socialDecay = 3 * (1 - $dna['sociability']);
        $stats['social'] = max(0, $stats['social'] - $socialDecay);

        // 5. Update mood based on stats
        $oldMood = $mood;
        $mood = $this->updateMood($mood, $stats, $dna);

        // Log mood shifts
        if (abs($mood['happiness'] - $oldMood['happiness']) > 15) {
            $timeline[] = [
                'tick' => $stats['age'],
                'event' => 'mood_shift',
                'data' => [
                    'type' => 'happiness',
                    'from' => $oldMood['happiness'],
                    'to' => $mood['happiness'],
                ],
            ];
        }

        // 6. Determine next action based on needs AND mood
        $previousAction = $state['current_action'];

        if ($stats['energy'] < 20) {
            $state['current_action'] = 'resting';
            $stats['energy'] = min(100, $stats['energy'] + 5);
            $mood['stress'] = max(0, $mood['stress'] - 5);
        } elseif ($stats['hunger'] > 70) {
            $state['current_action'] = 'foraging';
            $stats['hunger'] = max(0, $stats['hunger'] - 10);
        } elseif ($stats['social'] < 30 || ($mood['curiosity'] > 70 && $dna['sociability'] > 0.5)) {
            $state['current_action'] = 'socializing';
            $state['target_id'] = $this->findNearbyAgent($agent);
            $stats['social'] = min(100, $stats['social'] + 15);
            $mood['curiosity'] = max(0, $mood['curiosity'] - 10);
        } elseif ($mood['curiosity'] > 60) {
            $state['current_action'] = 'exploring';
            $mood['curiosity'] = max(0, $mood['curiosity'] - 5);
        } elseif ($mood['stress'] > 60) {
            $state['current_action'] = 'resting';
            $mood['stress'] = max(0, $mood['stress'] - 10);
        } else {
            $state['current_action'] = 'wandering';
        }

        // Keep timeline manageable (last 100 events)
        $timeline = array_slice($timeline, -100);

        // Update config
        $config['stats'] = $stats;
        $config['state'] = $state;
        $config['mood'] = $mood;
        $config['timeline'] = $timeline;
        $agent->config = $config;
        $agent->save();

        Log::info("Agent {$agent->name} evolved", [
            'stats' => $stats,
            'mood' => $mood,
            'action' => $state['current_action'],
        ]);

        return [
            'name' => $agent->name,
            'stats' => $stats,
            'mood' => $mood,
            'state' => $state,
        ];
    }

    /**
     * Update mood based on stats and DNA.
     */
    private function updateMood(array $mood, array $stats, array $dna): array
    {
        // Happiness: increases with high energy, low hunger, high social
        $happinessBase = (($stats['energy'] / 100) + (1 - $stats['hunger'] / 100) + ($stats['social'] / 100)) / 3 * 100;
        $mood['happiness'] = round($mood['happiness'] * 0.7 + $happinessBase * 0.3); // Smooth transition
        $mood['happiness'] = max(0, min(100, $mood['happiness']));

        // Stress: increases with low energy, high hunger, low social
        $stressBase = ((1 - $stats['energy'] / 100) + ($stats['hunger'] / 100) + (1 - $stats['social'] / 100)) / 3 * 100;
        $stressModifier = $dna['aggression'] * 0.3; // Aggressive agents stress more
        $mood['stress'] = round($mood['stress'] * 0.8 + $stressBase * 0.2 + $stressModifier * 10);
        $mood['stress'] = max(0, min(100, $mood['stress']));

        // Curiosity: increases over time, decreases when exploring/socializing
        $curiosityGain = $dna['sociability'] * 2; // Social agents are more curious
        $mood['curiosity'] = min(100, $mood['curiosity'] + $curiosityGain);

        return $mood;
    }

    /**
     * Find a nearby agent for social interaction.
     */
    private function findNearbyAgent(SceneAgent $currentAgent): ?int
    {
        $others = SceneAgent::where('id', '!=', $currentAgent->id)->get();
        if ($others->isEmpty()) {
            return null;
        }

        // Simple: pick a random other agent
        return $others->random()->id;
    }

    /**
     * Update an agent's position (for movement persistence).
     */
    public function updatePosition(SceneAgent $agent, array $position): void
    {
        $agent->position = $position;
        $agent->save();
    }

    /**
     * Get current stats for an agent.
     */
    public function getStats(SceneAgent $agent): array
    {
        return $agent->config['stats'] ?? [];
    }

    /**
     * Record an interaction between two agents.
     * Updates memory and relationship scores.
     */
    public function recordInteraction(SceneAgent $agent, string $withAgent, string $topic, string $summary): array
    {
        $config = $agent->config ?? [];
        $memory = $config['memory'] ?? ['conversations' => [], 'learned_facts' => []];
        $relationships = $config['relationships'] ?? [];

        // Add conversation to memory (keep last 20)
        $memory['conversations'][] = [
            'with' => strtolower($withAgent),
            'timestamp' => now()->toIso8601String(),
            'topic' => $topic,
            'summary' => $summary,
        ];
        $memory['conversations'] = array_slice($memory['conversations'], -20);

        // Update relationship
        $withKey = strtolower($withAgent);
        if (!isset($relationships[$withKey])) {
            $relationships[$withKey] = ['score' => 50, 'interactions' => 0, 'last_interaction' => null];
        }

        // Increase relationship score (diminishing returns)
        $currentScore = $relationships[$withKey]['score'];
        $increase = max(1, 10 * (1 - ($currentScore / 100)));
        $relationships[$withKey]['score'] = min(100, $currentScore + $increase);
        $relationships[$withKey]['interactions']++;
        $relationships[$withKey]['last_interaction'] = now()->toDateString();

        // Save memory and relationships
        $config['memory'] = $memory;
        $config['relationships'] = $relationships;
        $agent->config = $config;
        $agent->save();

        // --- DNA MUTATION: Positive social experience ---
        $this->mutateDNA($agent, 'sociability', 0.02, 'positive_interaction');

        // Log to timeline
        $this->logTimelineEvent($agent, 'interaction', [
            'with' => $withAgent,
            'topic' => $topic,
            'relationship_score' => $relationships[$withKey]['score'],
        ]);

        Log::info("Interaction recorded: {$agent->name} with {$withAgent}", [
            'topic' => $topic,
            'new_score' => $relationships[$withKey]['score'],
        ]);

        return [
            'agent' => $agent->name,
            'with' => $withAgent,
            'relationship_score' => $relationships[$withKey]['score'],
            'total_interactions' => $relationships[$withKey]['interactions'],
        ];
    }

    // ============================================
    // MODULAR EVOLUTION UTILITIES
    // ============================================

    /**
     * Mutate a specific DNA trait.
     * Call this from anywhere to adjust agent DNA based on experience.
     *
     * @param  SceneAgent  $agent  The agent to mutate
     * @param  string  $trait  The DNA trait to modify (speed, sociability, size, aggression)
     * @param  float  $amount  The amount to change (can be negative)
     * @param  string  $reason  Why this mutation happened (for logging)
     */
    public function mutateDNA(SceneAgent $agent, string $trait, float $amount, string $reason = 'unknown'): void
    {
        $config = $agent->config ?? [];
        $dna = $config['dna'] ?? [
            'speed' => 1.0,
            'sociability' => 0.5,
            'size' => 1.0,
            'aggression' => 0.3,
        ];

        if (!isset($dna[$trait])) {
            Log::warning("Attempted to mutate unknown DNA trait: {$trait}");

            return;
        }

        $oldValue = $dna[$trait];
        $dna[$trait] = max(0.1, min(2.0, $dna[$trait] + $amount)); // Clamp between 0.1 and 2.0

        // Only log if change was significant
        if (abs($dna[$trait] - $oldValue) >= 0.01) {
            $config['dna'] = $dna;
            $agent->config = $config;
            $agent->save();

            $this->logTimelineEvent($agent, 'dna_mutation', [
                'trait' => $trait,
                'from' => round($oldValue, 3),
                'to' => round($dna[$trait], 3),
                'reason' => $reason,
            ]);

            Log::info("DNA mutation: {$agent->name} {$trait} {$oldValue} -> {$dna[$trait]} ({$reason})");
        }
    }

    /**
     * Log an event to the agent's timeline.
     * Call this from anywhere to record significant events.
     *
     * @param  SceneAgent  $agent  The agent
     * @param  string  $event  Event type (e.g., 'interaction', 'mood_shift', 'dna_mutation')
     * @param  array  $data  Additional event data
     */
    public function logTimelineEvent(SceneAgent $agent, string $event, array $data = []): void
    {
        $config = $agent->config ?? [];
        $timeline = $config['timeline'] ?? [];
        $stats = $config['stats'] ?? ['age' => 0];

        $timeline[] = [
            'tick' => $stats['age'],
            'timestamp' => now()->toIso8601String(),
            'event' => $event,
            'data' => $data,
        ];

        // Keep last 100 events
        $config['timeline'] = array_slice($timeline, -100);
        $agent->config = $config;
        $agent->save();
    }

    /**
     * Get the agent's event timeline.
     */
    public function getTimeline(SceneAgent $agent): array
    {
        return $agent->config['timeline'] ?? [];
    }

    /**
     * Get agent's current mood.
     */
    public function getMood(SceneAgent $agent): array
    {
        return $agent->config['mood'] ?? [
            'happiness' => 50,
            'stress' => 20,
            'curiosity' => 50,
        ];
    }

    /**
     * Get agent's current DNA.
     */
    public function getDNA(SceneAgent $agent): array
    {
        return $agent->config['dna'] ?? [
            'speed' => 1.0,
            'sociability' => 0.5,
            'size' => 1.0,
            'aggression' => 0.3,
        ];
    }

    /**
     * Generate memory context for AI prompts.
     * Returns a string summarizing recent memories and relationships.
     *
     * Pulls from:
     * 1. Agent's config.memory (quick recall)
     * 2. ChatMessage table (conversation history)
     */
    public function getMemoryContext(SceneAgent $agent): string
    {
        $config = $agent->config ?? [];
        $memory = $config['memory'] ?? ['conversations' => [], 'learned_facts' => []];
        $relationships = $config['relationships'] ?? [];

        $context = '';

        // 1. Pull recent ChatMessages that mention this agent
        $agentType = strtolower($agent->type);
        $recentMessages = \App\Domains\Intelligence\Models\ChatMessage::where('response', 'LIKE', "%[{$agent->name}]%")
            ->orWhere('response', 'LIKE', '%[' . ucfirst($agentType) . ']%')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        if ($recentMessages->isNotEmpty()) {
            $context .= "Your recent conversations (from chat history):\n";
            foreach ($recentMessages->reverse() as $msg) {
                // Extract just the agent's part of the response
                $response = $msg->response ?? '';
                if (preg_match('/\[' . $agent->name . '\](.{0,150})/i', $response, $matches)) {
                    $snippet = trim($matches[1]);
                    if ($snippet) {
                        $timeAgo = $msg->created_at->diffForHumans();
                        $context .= "- You said: \"{$snippet}...\" ({$timeAgo})\n";
                    }
                }
            }
            $context .= "\n";
        }

        // 2. Quick memory from config (agent-to-agent summaries)
        $recentConvos = array_slice($memory['conversations'], -5);
        if (!empty($recentConvos)) {
            $context .= "Your memories of other creatures:\n";
            foreach ($recentConvos as $convo) {
                $context .= "- {$convo['summary']} (talked with {$convo['with']})\n";
            }
            $context .= "\n";
        }

        // 3. Relationships from config
        if (!empty($relationships)) {
            $context .= "Your relationships:\n";
            foreach ($relationships as $name => $rel) {
                $score = $rel['score'] ?? 50;
                $bond = $score > 80 ? 'very close' : ($score > 60 ? 'friendly' : ($score > 40 ? 'neutral' : 'distant'));
                $interactions = $rel['interactions'] ?? 0;
                $context .= '- ' . ucfirst($name) . ": {$bond} ({$score}/100, {$interactions} conversations)\n";
            }
        }

        // 4. Learned facts
        if (!empty($memory['learned_facts'])) {
            $context .= "\nThings you've learned:\n";
            foreach (array_slice($memory['learned_facts'], -5) as $fact) {
                $context .= "- {$fact}\n";
            }
        }

        return $context;
    }

    /**
     * Add a learned fact to an agent's memory.
     */
    public function learnFact(SceneAgent $agent, string $fact): void
    {
        $config = $agent->config ?? [];
        $memory = $config['memory'] ?? ['conversations' => [], 'learned_facts' => []];

        // Avoid duplicates
        if (!in_array($fact, $memory['learned_facts'])) {
            $memory['learned_facts'][] = $fact;
            $memory['learned_facts'] = array_slice($memory['learned_facts'], -20); // Keep last 20
        }

        $config['memory'] = $memory;
        $agent->config = $config;
        $agent->save();
    }

    /**
     * Get all relationships for an agent (for visualization).
     */
    public function getRelationships(SceneAgent $agent): array
    {
        return $agent->config['relationships'] ?? [];
    }
}
