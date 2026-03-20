<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class DefaultChatWorkflowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::first(); // Assuming at least one user exists, usually ID 1

        $schema = [
            'nodes' => [
                [
                    'id' => 'node_start',
                    'type' => 'trigger',
                    'label' => 'Chat Input',
                    'x' => 100,
                    'y' => 200,
                    'data' => [],
                ],
                [
                    'id' => 'node_llm',
                    'type' => 'action',
                    'label' => 'Gemma 3 (Chat)',
                    'x' => 400,
                    'y' => 200,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are a helpful and intelligent AI assistant.',
                        'use_conversation_history' => true,
                    ],
                ],
                [
                    'id' => 'node_output',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 700,
                    'y' => 200,
                    'data' => [],
                ],
            ],
            'connections' => [
                [
                    'from' => 'node_start',
                    'to' => 'node_llm',
                    'mapping' => ['user_message' => 'prompt'],
                ],
                [
                    'from' => 'node_llm',
                    'to' => 'node_output',
                    'mapping' => ['response' => 'message'],
                ],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Default Chat'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null, // Standalone
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('Default Chat Workflow seeded successfully.');
    }
}
