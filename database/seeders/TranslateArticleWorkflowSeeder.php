<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class TranslateArticleWorkflowSeeder extends Seeder
{
    /**
     * Seed the article translation generation workflow.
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
                        'description' => 'Expects inputs: article_id, source_lang, target_lang, content, title',
                    ],
                ],
                [
                    'id' => 'translate_content',
                    'type' => 'action',
                    'label' => 'Translate Content',
                    'x' => 300,
                    'y' => 200,
                    'data' => [
                        'translate_source_lang' => '{{source_lang}}',
                        'translate_target_langs' => '{{target_lang}}',
                        'translate_title' => '{{title}}',
                        'model' => 'gemma3:latest',
                    ],
                ],
            ],
            'connections' => [
                [
                    'from' => 'trigger',
                    'to' => 'translate_content',
                    'mapping' => [
                        'content' => 'content', 
                        'title' => 'title', 
                        'source_lang' => 'source_lang', 
                        'target_lang' => 'target_lang', 
                        'article_id' => 'article_id'
                    ],
                ]
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Translate Article'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => $websiteId,
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('Translate Article workflow seeded.');
    }
}
