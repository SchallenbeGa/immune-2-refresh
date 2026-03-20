<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

/**
 * EvolutionWorkflowSeeder
 *
 * Defines the "Universal Evolution Protocol".
 * This workflow takes an agent's current state as input and:
 * 1. Calculates new stats (Hunger, Energy, Social) via Python Formula
 * 2. Determines the next best action via Python Logic
 * 3. Returns the updated state.
 *
 * This effectively moves the "Game Rules" from PHP/Hardcoded logic
 * into a modifiable, visual workflow.
 */
class EvolutionWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        $schema = [
            'nodes' => [
                // 1. Input Node (Receives Agent State)
                [
                    'id' => 'node_start',
                    'type' => 'trigger',
                    'label' => 'Input State',
                    'x' => 50,
                    'y' => 300,
                    'data' => [],
                ],

                // 2. Stats Calculation (The Physics Engine)
                [
                    'id' => 'node_calc_stats',
                    'type' => 'action',
                    'label' => 'Calculate Stats',
                    'x' => 250,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => <<<'PYTHON'
agent = input_data.get('agent', {})
stats = agent.get('stats', {})
dna = agent.get('dna', {})
time_of_day = input_data.get('time_of_day', 12)

# --- GAME RULES ---

# 1. Age
stats['age'] = stats.get('age', 0) + 1

# 2. Hunger (Increases based on size)
size_factor = dna.get('size', 1.0) * 2
stats['hunger'] = min(100, stats.get('hunger', 0) + size_factor)

# 3. Energy (Decreases based on speed and hunger)
config = agent.get('config', {})
stats = config.get('stats', {'age': 0, 'hunger': 50, 'energy': 50, 'social': 50})
mood = config.get('mood', {'happiness': 50, 'stress': 20, 'curiosity': 50})
dna = config.get('dna', {'sociability': 0.5, 'aggression': 0.1})

# 1. Update Stats
stats['age'] += 1
stats['hunger'] = min(100, stats['hunger'] + 0.5)
stats['energy'] = max(0, stats['energy'] - 0.2)
stats['social'] = max(0, stats['social'] - 0.1)

# 2. Update Mood
if stats['hunger'] > 70 or stats['social'] < 20:
    mood['stress'] = min(100, mood.get('stress', 0) + 2)
else:
    mood['stress'] = max(0, mood.get('stress', 0) - 1)

if stats['energy'] > 80:
    mood['happiness'] = min(100, mood.get('happiness', 50) + 1)
elif stats['energy'] < 20:
    mood['happiness'] = max(0, mood.get('happiness', 50) - 2)

# 3. DNA Mutation (Micro-evolution)
# If social needs are met consistently, sociability gene strengthens
if stats['social'] > 80 and mood['happiness'] > 60:
    dna['sociability'] = min(1.0, dna.get('sociability', 0.5) + 0.001)

result = {
    'updated_stats': stats,
    'updated_mood': mood,
    'updated_dna': dna,
    'agent_context': agent
}
PYTHON
                    ],
                ],

                // 3. Decision Engine (The Brain)
                [
                    'id' => 'node_decision',
                    'type' => 'action',
                    'label' => 'Decide Action',
                    'x' => 500,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => <<<'PYTHON'
stats = input_data.get('updated_stats', {})
mood = input_data.get('updated_mood', {})
dna = input_data.get('updated_dna', {})
agent = input_data.get('agent_context', {})

current_action = 'idle'
target = None

# Decision Logic based on Stats AND Mood
if stats.get('hunger', 0) > 80:
    current_action = 'foraging'
    target = 'food_source'
elif stats.get('energy', 0) < 20:
    current_action = 'resting'
elif stats.get('social', 0) < 30:
    current_action = 'socializing' 
    target = 'nearest_agent'
elif mood.get('curiosity', 0) > 70:
    current_action = 'exploring'
else:
    current_action = 'wandering'

result = {
    'action': current_action, 
    'target': target, 
    'final_stats': stats,
    'final_mood': mood,
    'final_dna': dna
}
PYTHON
                    ],
                ],

                // 4. Output Formatter
                [
                    'id' => 'node_output',
                    'type' => 'action',
                    'label' => 'Format Output',
                    'x' => 750,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => <<<'PYTHON'
action = input_data.get('action')
stats = input_data.get('final_stats')
mood = input_data.get('final_mood')
dna = input_data.get('final_dna')
target = input_data.get('target')

result = {
    'status': 'success',
    'updates': {
        'state': {'current_action': action, 'target': target},
        'stats': stats,
        'mood': mood,
        'dna': dna
    }
}
PYTHON
                    ],
                ],

                // 5. Save State API Call
                [
                    'id' => 'node_save',
                    'type' => 'action',
                    'label' => 'Save to DB',
                    'x' => 950,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => <<<'PYTHON'
import requests
import json

updates = input_data.get('updates', {})
agent = input_data.get('agent_context', {})
agent_id = agent.get('id')

if agent_id and updates:
    headers = {
        'Content-Type': 'application/json',
        'X-Internal-Secret': 'secret123' 
    }
    url = f"http://localhost:8000/api/internal/agent/{agent_id}/state"
    
    try:
        resp = requests.post(url, json=updates, headers=headers, timeout=2)
        result = {'status': 'saved', 'code': resp.status_code}
    except Exception as e:
        result = {'status': 'error', 'error': str(e)}
else:
    result = {'status': 'skipped', 'reason': 'no agent id or updates'}
PYTHON
                    ],
                ],
            ],
            'connections' => [
                ['from' => 'node_start', 'to' => 'node_calc_stats'],
                ['from' => 'node_calc_stats', 'to' => 'node_decision'],
                ['from' => 'node_decision', 'to' => 'node_output'],
                ['from' => 'node_output', 'to' => 'node_save'],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Agent Evolution Protocol'],
            [
                'schema' => $schema,
                'user_id' => $admin ? $admin->id : 1,
                'trigger_type' => 'manual',
                'is_active' => true,
            ]
        );
    }
}
