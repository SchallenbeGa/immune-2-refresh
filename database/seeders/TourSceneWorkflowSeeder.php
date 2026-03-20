<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class TourSceneWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        $schema = [
            'nodes' => [
                // 1. Trigger
                [
                    'id' => 'node_start',
                    'type' => 'trigger',
                    'label' => 'Chat Input',
                    'x' => 50,
                    'y' => 200,
                    'data' => [],
                ],

                // ---------------- BEAR ----------------
                [
                    'id' => 'node_bear_ai',
                    'type' => 'action',
                    'label' => 'Bear AI',
                    'x' => 300,
                    'y' => 200,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are the Guardian Bear of this digital forest. You are wise, slow-spoken, and protective. You speak with a deep, rumbling warmth. IMPORTANT: You must directly answer or respond to what the user says. Do NOT ignore their question. Do NOT use parentheses or describe actions. Only speak dialogue.',
                        'use_conversation_history' => false,
                    ],
                ],
                [
                    'id' => 'node_bear_fmt',
                    'type' => 'action',
                    'label' => 'Code Execution', // Formats with [Bear] prefix
                    'x' => 500,
                    'y' => 200,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => "msg = input_data.get('response', '')\nresult = {'message': '[Bear] ' + msg}",
                    ],
                ],
                [
                    'id' => 'node_bear_out',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 700,
                    'y' => 200,
                    'data' => [],
                ],
                [
                    'id' => 'node_delay_1',
                    'type' => 'action',
                    'label' => 'Delay 2s',
                    'x' => 900,
                    'y' => 200,
                    'data' => ['delay_seconds' => '2'],
                ],

                // ---------------- DEER ----------------
                [
                    'id' => 'node_deer_ai',
                    'type' => 'action',
                    'label' => 'Deer AI',
                    'x' => 300,
                    'y' => 400,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are the Mystical Deer, an observer of timelines and data streams. You are elegant, soft-spoken. IMPORTANT: You must directly answer or respond to what the user says. Keep your response brief and relevant to their question. Do NOT ignore their input. Do NOT use parentheses or describe actions. Only speak dialogue.',
                        'use_conversation_history' => false,
                    ],
                ],
                [
                    'id' => 'node_deer_fmt',
                    'type' => 'action',
                    'label' => 'Code Execution',
                    'x' => 500,
                    'y' => 400,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => "msg = input_data.get('response', '')\nresult = {'message': '[Deer] ' + msg}",
                    ],
                ],
                [
                    'id' => 'node_deer_out',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 700,
                    'y' => 400,
                    'data' => [],
                ],
                [
                    'id' => 'node_delay_2',
                    'type' => 'action',
                    'label' => 'Delay 2s',
                    'x' => 900,
                    'y' => 400,
                    'data' => ['delay_seconds' => '2'],
                ],

                // ---------------- RACCOON ----------------
                [
                    'id' => 'node_raccoon_ai',
                    'type' => 'action',
                    'label' => 'Raccoon AI',
                    'x' => 300,
                    'y' => 600,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are the Street-Smart Raccoon. You know all the shortcuts and secrets. You are practical and clever. IMPORTANT: You must directly answer or respond to what the user says. Be brief and relevant. Do NOT ignore their question. Do NOT use parentheses or describe actions. Only speak dialogue.',
                        'use_conversation_history' => false,
                    ],
                ],
                [
                    'id' => 'node_raccoon_fmt',
                    'type' => 'action',
                    'label' => 'Code Execution',
                    'x' => 500,
                    'y' => 600,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => "msg = input_data.get('response', '')\nresult = {'message': '[Raccoon] ' + msg}",
                    ],
                ],
                [
                    'id' => 'node_raccoon_out',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 700,
                    'y' => 600,
                    'data' => [],
                ],
            ],
            'connections' => [
                // Bear Flow
                ['from' => 'node_start', 'to' => 'node_bear_ai', 'mapping' => ['user_message' => 'prompt']],
                ['from' => 'node_bear_ai', 'to' => 'node_bear_fmt', 'mapping' => []], // Auto pass output? Need to check slv.py logic. Default behavior is to pass all outputs as inputs.
                ['from' => 'node_bear_fmt', 'to' => 'node_bear_out', 'mapping' => ['message' => 'message']],
                ['from' => 'node_bear_out', 'to' => 'node_delay_1'],

                // Deer Flow
                ['from' => 'node_delay_1', 'to' => 'node_deer_ai', 'mapping' => ['user_message' => 'prompt']], // Pass original message? Or just trigger. AI needs prompt.
                // Issue: node_start output might not be available at node_delay_1 output.
                // But slv.py usually merges inputs.
                // Let's rely on 'prompt' being available from the chain or just hardcode input if possible?
                // Actually, for simplicity, all AI nodes can use the original user input if persisted, but here 'node_delay_1' output is just timing.
                // Handled by slv.py: inputs are cumulative? Or previous node only?
                // SLV.py logic: inputs = previous_node_result.
                // So node_deer_ai needs 'prompt'. node_delay_1 returns {}.
                // We might need to map 'user_message' from 'node_start' directly?
                // Current builder supports mapping from specific node if backend supports it.
                // Backend 'get_node_inputs' usually takes from immediate parents.
                // HACK: I will chain them differently or use a "Merger".
                // OR: I can map from 'node_start' if I add a connection from start to deer_ai?
                // Yes, multiple parents support.
                ['from' => 'node_start', 'to' => 'node_deer_ai', 'mapping' => ['user_message' => 'prompt']],
                ['from' => 'node_delay_1', 'to' => 'node_deer_ai'], // For trigger timing

                ['from' => 'node_deer_ai', 'to' => 'node_deer_fmt'],
                ['from' => 'node_deer_fmt', 'to' => 'node_deer_out', 'mapping' => ['message' => 'message']],
                ['from' => 'node_deer_out', 'to' => 'node_delay_2'],

                // Raccoon Flow
                ['from' => 'node_start', 'to' => 'node_raccoon_ai', 'mapping' => ['user_message' => 'prompt']],
                ['from' => 'node_delay_2', 'to' => 'node_raccoon_ai'], // Timing trigger

                ['from' => 'node_raccoon_ai', 'to' => 'node_raccoon_fmt'],
                ['from' => 'node_raccoon_fmt', 'to' => 'node_raccoon_out', 'mapping' => ['message' => 'message']],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'tour'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null,
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('Tour Scene Workflow seeded successfully.');
    }
}
