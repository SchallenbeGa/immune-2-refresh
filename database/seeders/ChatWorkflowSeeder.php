<?php

namespace Database\Seeders;

use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class ChatWorkflowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $workflows = [
            // Quick Model Workflows (Single LLM Node)
            [
                'name' => 'Gemma 3 Chat',
                'model' => 'gemma3:latest',
                'description' => 'Fast, efficient chat with Gemma 3 (Default)',
                'icon' => '⚡',
            ],
            [
                'name' => 'Qwen 3 Chat',
                'model' => 'qwen3:0.6b',
                'description' => 'Ultra-fast responses with Qwen 3',
                'icon' => '🚀',
            ],
            [
                'name' => 'Llama 2 Chat',
                'model' => 'llama2:latest',
                'description' => 'Reliable chat with Llama 2',
                'icon' => '🦙',
            ],
            [
                'name' => 'Mistral Chat',
                'model' => 'mistral:latest',
                'description' => 'Advanced chat with Mistral',
                'icon' => '🌪️',
            ],

            // Advanced Multi-Node Workflow
            [
                'name' => 'Chat Assistant',
                'model' => 'gemma3:latest',
                'description' => 'Example multi-node chat workflow',
                'icon' => '🤖',
                'multi_node' => true,
            ],
        ];

        foreach ($workflows as $workflowData) {
            $isMultiNode = $workflowData['multi_node'] ?? false;

            if ($isMultiNode) {
                // Multi-node workflow (original Chat Assistant)
                $workflow = Workflow::create([
                    'user_id' => 1,
                    'website_id' => null,
                    'name' => $workflowData['name'],
                    'trigger_type' => 'chat',
                    'trigger_config' => null,
                    'is_active' => true,
                    'schema' => [
                        'nodes' => [
                            [
                                'id' => 'node_1',
                                'type' => 'trigger',
                                'label' => 'User Message',
                                'x' => 50,
                                'y' => 200,
                                'data' => [
                                    'input_variable' => 'user_message',
                                ],
                            ],
                            [
                                'id' => 'node_2',
                                'type' => 'action',
                                'label' => 'AI Processing',
                                'x' => 350,
                                'y' => 200,
                                'data' => [
                                    'model' => $workflowData['model'],
                                    'system_prompt' => 'You are a helpful AI assistant. Answer questions clearly and concisely.',
                                    'use_conversation_history' => true,
                                ],
                            ],
                            [
                                'id' => 'node_3',
                                'type' => 'action',
                                'label' => 'Send Response',
                                'x' => 650,
                                'y' => 200,
                                'data' => [
                                    'action_type' => 'chat_response',
                                ],
                            ],
                        ],
                        'connections' => [
                            [
                                'from' => 'node_1',
                                'to' => 'node_2',
                                'mapping' => ['user_message' => 'prompt'],
                            ],
                            [
                                'from' => 'node_2',
                                'to' => 'node_3',
                                'mapping' => ['response' => 'message'],
                            ],
                        ],
                    ],
                ]);
            } else {
                // Simple single-node LLM workflow
                $workflow = Workflow::create([
                    'user_id' => 1,
                    'website_id' => null,
                    'name' => $workflowData['name'],
                    'trigger_type' => 'chat',
                    'trigger_config' => null,
                    'is_active' => true,
                    'schema' => [
                        'nodes' => [
                            [
                                'id' => 'llm_node',
                                'type' => 'action',
                                'label' => $workflowData['name'],
                                'x' => 200,
                                'y' => 200,
                                'data' => [
                                    'model' => $workflowData['model'],
                                    'system_prompt' => 'You are a helpful AI assistant. Answer questions clearly and concisely.',
                                    'use_conversation_history' => true,
                                ],
                            ],
                        ],
                        'connections' => [],
                    ],
                ]);
            }

            $this->command->info("{$workflowData['icon']} {$workflow->name} (ID: {$workflow->id}) created");
        }

        $this->command->info("\n✅ All chat workflows created successfully!");
    }
}
