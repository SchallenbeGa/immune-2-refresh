<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

/**
 * NewsInjectorWorkflowSeeder
 *
 * Creates a workflow that:
 * 1. Fetches today's news (via HTTP or mock)
 * 2. Formats it as a world event
 * 3. Sends it to all agents to react
 *
 * This links the "game world" to real life, allowing AI to evolve based on current events.
 */
class NewsInjectorWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        $schema = [
            'nodes' => [
                // 1. Trigger - Scheduled at 8:00, 12:00, 18:00
                [
                    'id' => 'node_start',
                    'type' => 'trigger',
                    'label' => 'Schedule (8:00, 12:00, 18:00)',
                    'x' => 50,
                    'y' => 300,
                    'data' => [
                        'schedule' => '0 8,12,18 * * *', // Cron: At 8:00, 12:00, 18:00 every day
                        'schedule_hours' => [8, 12, 18], // Easy parsing for Laravel command
                    ],
                ],

                // 2. Fetch News - Code Execution that simulates fetching news
                // In production, this would call an external API
                [
                    'id' => 'node_fetch_news',
                    'type' => 'action',
                    'label' => 'Fetch News',
                    'x' => 250,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => <<<'PYTHON'
# Fetch news passed from the frontend/controller input
news_headline = input_data.get('inputs', {}).get('news_headline')
news_content = input_data.get('inputs', {}).get('news_content')

# If no input provided (e.g. manual trigger), fallback to user query parsing or generic
if not news_headline:
    user_query = input_data.get('user_query', '')
    if '[NEWS]' in user_query:
        news_headline = user_query.replace('[NEWS]', '').strip()
    else:
        news_headline = "A quiet day in the forest."

result = {
    'date': 'today',
    'headline': news_headline,
    'world_event': f"[WORLD NEWS] {news_headline}"
}
PYTHON
                    ],
                ],

                // 3. Format as World Event for Bear
                [
                    'id' => 'node_event_format',
                    'type' => 'action',
                    'label' => 'Format Event',
                    'x' => 450,
                    'y' => 300,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => <<<'PYTHON'
headline = input_data.get('headline', 'Something happened in the world.')
result = {
    'prompt': f"You just heard this news: '{headline}'. How does this make you feel? Share a brief thought with the forest creatures."
}
PYTHON
                    ],
                ],

                // 4. Bear Reacts
                [
                    'id' => 'node_bear_react',
                    'type' => 'action',
                    'label' => 'Bear Reaction',
                    'x' => 650,
                    'y' => 200,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are the Guardian Bear. React thoughtfully to world news. Be wise and protective. Keep it to 1-2 sentences. Do NOT use parentheses.',
                        'use_conversation_history' => false,
                    ],
                ],
                [
                    'id' => 'node_bear_output',
                    'type' => 'action',
                    'label' => 'Bear Output',
                    'x' => 850,
                    'y' => 200,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => "msg = input_data.get('response', '')\nresult = {'message': '[Bear] ' + msg}",
                    ],
                ],
                [
                    'id' => 'node_bear_chat',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 1050,
                    'y' => 200,
                    'data' => [],
                ],

                // 5. Delay before Deer
                [
                    'id' => 'node_delay_1',
                    'type' => 'action',
                    'label' => 'Delay 3s',
                    'x' => 1050,
                    'y' => 300,
                    'data' => ['delay_seconds' => '3'],
                ],

                // 6. Deer Reacts
                [
                    'id' => 'node_deer_react',
                    'type' => 'action',
                    'label' => 'Deer Reaction',
                    'x' => 650,
                    'y' => 400,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are the Mystical Deer. React poetically to world news. Be enigmatic. Keep it to 1-2 sentences. Do NOT use parentheses.',
                        'use_conversation_history' => false,
                    ],
                ],
                [
                    'id' => 'node_deer_output',
                    'type' => 'action',
                    'label' => 'Deer Output',
                    'x' => 850,
                    'y' => 400,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => "msg = input_data.get('response', '')\nresult = {'message': '[Deer] ' + msg}",
                    ],
                ],
                [
                    'id' => 'node_deer_chat',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 1050,
                    'y' => 400,
                    'data' => [],
                ],

                // 7. Delay before Raccoon
                [
                    'id' => 'node_delay_2',
                    'type' => 'action',
                    'label' => 'Delay 3s',
                    'x' => 1050,
                    'y' => 500,
                    'data' => ['delay_seconds' => '3'],
                ],

                // 8. Raccoon Reacts
                [
                    'id' => 'node_raccoon_react',
                    'type' => 'action',
                    'label' => 'Raccoon Reaction',
                    'x' => 650,
                    'y' => 600,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are the Street-Smart Raccoon. React cynically to world news. Be practical. Keep it to 1-2 sentences. Do NOT use parentheses.',
                        'use_conversation_history' => false,
                    ],
                ],
                [
                    'id' => 'node_raccoon_output',
                    'type' => 'action',
                    'label' => 'Raccoon Output',
                    'x' => 850,
                    'y' => 600,
                    'data' => [
                        'code_language' => 'python',
                        'code_snippet' => "msg = input_data.get('response', '')\nresult = {'message': '[Raccoon] ' + msg}",
                    ],
                ],
                [
                    'id' => 'node_raccoon_chat',
                    'type' => 'action',
                    'label' => 'Chat Output',
                    'x' => 1050,
                    'y' => 600,
                    'data' => [],
                ],
            ],
            'connections' => [
                // Fetch and Format
                ['from' => 'node_start', 'to' => 'node_fetch_news'],
                ['from' => 'node_fetch_news', 'to' => 'node_event_format'],

                // Bear Flow
                ['from' => 'node_event_format', 'to' => 'node_bear_react', 'mapping' => ['prompt' => 'prompt']],
                ['from' => 'node_bear_react', 'to' => 'node_bear_output'],
                ['from' => 'node_bear_output', 'to' => 'node_bear_chat', 'mapping' => ['message' => 'message']],
                ['from' => 'node_bear_chat', 'to' => 'node_delay_1'],

                // Deer Flow (after Bear)
                ['from' => 'node_event_format', 'to' => 'node_deer_react', 'mapping' => ['prompt' => 'prompt']],
                ['from' => 'node_delay_1', 'to' => 'node_deer_react'], // Timing
                ['from' => 'node_deer_react', 'to' => 'node_deer_output'],
                ['from' => 'node_deer_output', 'to' => 'node_deer_chat', 'mapping' => ['message' => 'message']],
                ['from' => 'node_deer_chat', 'to' => 'node_delay_2'],

                // Raccoon Flow (after Deer)
                ['from' => 'node_event_format', 'to' => 'node_raccoon_react', 'mapping' => ['prompt' => 'prompt']],
                ['from' => 'node_delay_2', 'to' => 'node_raccoon_react'], // Timing
                ['from' => 'node_raccoon_react', 'to' => 'node_raccoon_output'],
                ['from' => 'node_raccoon_output', 'to' => 'node_raccoon_chat', 'mapping' => ['message' => 'message']],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'news_injector'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null,
                'trigger_type' => 'scheduled', // Detected by Laravel scheduler
                'trigger_config' => [
                    'schedule' => [
                        'hours' => [8, 12, 18], // Run at 8 AM, 12 PM, 6 PM
                        'cron' => '0 8,12,18 * * *',
                    ],
                ],
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('News Injector Workflow seeded successfully.');
    }
}
