<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class AudioWorkflowSeeder extends Seeder
{
    /**
     * Seed the article audio generation workflow.
     */
    public function run(): void
    {
        $admin = User::first();
        // Standalone workflow - no website_id so it appears on /workflows page
        $websiteId = null;

        $schema = [
            'nodes' => [
                [
                    'id' => 'trigger',
                    'type' => 'trigger',
                    'label' => 'Valid Trigger',
                    'x' => 50,
                    'y' => 200,
                    'data' => [
                        'description' => 'Expects inputs: article_id, lang, content',
                    ],
                ],
                [
                    'id' => 'generate_audio',
                    'type' => 'action',
                    'label' => 'Audio Generate',
                    'x' => 300,
                    'y' => 200,
                    'data' => [
                        'audio_lang' => '{{lang}}', // Fallback if input mapping fails, though mapping below handles it
                    ],
                ],
                [
                    'id' => 'update_article',
                    'type' => 'action',
                    'label' => 'Database Action',
                    'x' => 600,
                    'y' => 200,
                    'data' => [
                        'db_table' => 'article_translations',
                        'db_operation' => 'update',
                        'db_where' => json_encode(['article_id' => '{{article_id}}', 'lang' => '{{lang}}']),
                        'db_fields' => json_encode(['audio_path' => '{{audio_path}}']),
                    ],
                ],
            ],
            'connections' => [
                [
                    'from' => 'trigger',
                    'to' => 'generate_audio',
                    'mapping' => ['content' => 'text', 'lang' => 'lang', 'article_id' => 'article_id'],
                ],
                [
                    'from' => 'generate_audio',
                    'to' => 'update_article',
                    'mapping' => ['audio_path' => 'audio_path'],
                    // Note: article_id and lang are preserved in context because we updated nodes.py to merge inputs
                ],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Generate Article Audio'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => $websiteId,
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('Generate Article Audio workflow seeded.');

        // Generic TTS Workflow (No DB Update)
        $genericSchema = [
            'nodes' => [
                [
                    'id' => 'trigger',
                    'type' => 'trigger',
                    'label' => 'Trigger',
                    'x' => 50,
                    'y' => 200,
                    'data' => [
                        'description' => 'Expects inputs: lang, content',
                    ],
                ],
                [
                    'id' => 'generate_audio',
                    'type' => 'action',
                    'label' => 'Audio Generate',
                    'x' => 300,
                    'y' => 200,
                    'data' => [
                        'audio_lang' => '{{lang}}',
                    ],
                ],
            ],
            'connections' => [
                [
                    'from' => 'trigger',
                    'to' => 'generate_audio',
                    'mapping' => ['content' => 'text', 'lang' => 'lang'],
                ],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Generic TTS'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => $websiteId,
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $genericSchema,
            ]
        );

        $this->command->info('Generic TTS workflow seeded.');
    }
}
