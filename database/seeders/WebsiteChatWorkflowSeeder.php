<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use App\Domains\Publishing\Models\Website;
use Illuminate\Database\Seeder;

class WebsiteChatWorkflowSeeder extends Seeder
{
    /**
     * Seed a triage chat workflow for websites.
     * This workflow handles chat bubble interactions on website previews.
     */
    public function run(): void
    {
        $admin = User::first();

        // Get first website or create a placeholder
        $website = Website::first();
        $websiteId = $website ? $website->id : null;

        $schema = [
            'nodes' => [
                // 1. Trigger: User message from chat bubble
                [
                    'id' => 'node_1',
                    'type' => 'trigger',
                    'label' => 'Chat Input',
                    'x' => 50,
                    'y' => 200,
                    'data' => [
                        'description' => 'Receives messages from website chat bubble',
                    ],
                ],
                // 2. Triage: Classify user intent
                [
                    'id' => 'node_2',
                    'type' => 'action',
                    'label' => 'AI Triage',
                    'x' => 250,
                    'y' => 200,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => <<<'PROMPT'
You are a triage assistant. Classify the user's message into one of these categories:
- "support": Technical issues, bugs, complaints
- "sales": Product inquiries, pricing, demos
- "general": General questions, greetings, small talk

Respond ONLY with the category name (support, sales, or general). No other text.
PROMPT
                    ],
                ],
                // 3. Conditional: Route based on triage
                [
                    'id' => 'node_3',
                    'type' => 'action',
                    'label' => 'Conditional',
                    'x' => 450,
                    'y' => 200,
                    'data' => [
                        'condition_field' => 'response',
                        'conditions' => [
                            ['value' => 'support', 'branch' => 'support_branch'],
                            ['value' => 'sales', 'branch' => 'sales_branch'],
                            ['value' => 'general', 'branch' => 'general_branch'],
                        ],
                    ],
                ],
                // 4a. Support Branch: AI with support persona
                [
                    'id' => 'node_support',
                    'type' => 'action',
                    'label' => 'AI Support Agent',
                    'x' => 650,
                    'y' => 50,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => <<<'PROMPT'
You are a friendly and empathetic support agent. Help users with their technical issues.
- Be patient and understanding
- Ask clarifying questions if needed
- Provide step-by-step solutions when possible
- If you can't solve the issue, offer to escalate to a human agent
PROMPT
                    ],
                ],
                // 4b. Sales Branch: AI with sales persona
                [
                    'id' => 'node_sales',
                    'type' => 'action',
                    'label' => 'AI Sales Agent',
                    'x' => 650,
                    'y' => 200,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => <<<'PROMPT'
You are a helpful sales assistant. Help users learn about products and services.
- Be enthusiastic but not pushy
- Answer questions about features and pricing
- Offer to schedule demos or connect with a human sales rep
- Highlight key benefits and use cases
PROMPT
                    ],
                ],
                // 4c. General Branch: AI with friendly persona
                [
                    'id' => 'node_general',
                    'type' => 'action',
                    'label' => 'AI Assistant',
                    'x' => 650,
                    'y' => 350,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => <<<'PROMPT'
You are a friendly website assistant. Help visitors with general questions.
- Be warm and welcoming
- Answer questions about the website and company
- Guide users to relevant pages or resources
- Keep responses concise and helpful
PROMPT
                    ],
                ],
                // 5. Output: Send response back to chat
                [
                    'id' => 'node_output',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 900,
                    'y' => 200,
                    'data' => [
                        'description' => 'Sends response back to website chat bubble',
                    ],
                ],
                // 6. Database Action: Log conversation
                [
                    'id' => 'node_log',
                    'type' => 'action',
                    'label' => 'Database Action',
                    'x' => 1100,
                    'y' => 200,
                    'data' => [
                        'db_table' => 'site_settings',
                        'db_operation' => 'create',
                        'db_fields' => json_encode([
                            'key' => 'chat_log_{{timestamp}}',
                            'value' => '{{response}}',
                            'site_id' => $websiteId,
                        ]),
                    ],
                ],
            ],
            'connections' => [
                // Input -> Triage
                [
                    'from' => 'node_1',
                    'to' => 'node_2',
                    'mapping' => ['user_message' => 'prompt'],
                ],
                // Triage -> Conditional
                [
                    'from' => 'node_2',
                    'to' => 'node_3',
                    'mapping' => ['response' => 'response'],
                ],
                // Conditional -> Support (when category = support)
                [
                    'from' => 'node_3',
                    'to' => 'node_support',
                    'condition' => 'support',
                ],
                // Conditional -> Sales (when category = sales)
                [
                    'from' => 'node_3',
                    'to' => 'node_sales',
                    'condition' => 'sales',
                ],
                // Conditional -> General (when category = general)
                [
                    'from' => 'node_3',
                    'to' => 'node_general',
                    'condition' => 'general',
                ],
                // All branches -> Output
                [
                    'from' => 'node_support',
                    'to' => 'node_output',
                    'mapping' => ['response' => 'message'],
                ],
                [
                    'from' => 'node_sales',
                    'to' => 'node_output',
                    'mapping' => ['response' => 'message'],
                ],
                [
                    'from' => 'node_general',
                    'to' => 'node_output',
                    'mapping' => ['response' => 'message'],
                ],
                // Output -> Log
                [
                    'from' => 'node_output',
                    'to' => 'node_log',
                    'mapping' => ['response' => 'response'],
                ],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Website Chat Triage'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => $websiteId,
                'trigger_type' => 'chat',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('Website Chat Triage Workflow seeded successfully.');
        $this->command->info('This workflow routes chat messages through AI triage to specialized agents.');
    }
}
