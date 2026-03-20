<?php

namespace Database\Seeders;

use App\Domains\Identity\Models\User;
use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class ArticleGeneratorSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::first();

        $schema = [
            'nodes' => [
                [
                    'id' => 'node_1',
                    'type' => 'trigger',
                    'label' => 'Schedule (Daily 8:00 AM)',
                    'x' => 50,
                    'y' => 200,
                    'data' => [
                        'schedule' => '0 8 * * *',
                    ],
                ],
                [
                    'id' => 'node_2',
                    'type' => 'action',
                    'label' => 'Web Search',
                    'x' => 250,
                    'y' => 200,
                    'data' => [
                        'search_query' => 'Latest technology news',
                        'search_timelimit' => 'd',
                        'search_region' => 'wt-wt',
                        'search_max_results' => 5,
                        'search_safesearch' => 'moderate',
                    ],
                ],
                [
                    'id' => 'node_3',
                    'type' => 'action',
                    'label' => 'URL Scraper',
                    'x' => 450,
                    'y' => 200,
                    'data' => [
                        'scraper_url' => '',
                        'scraper_ua' => 'browser',
                        'scraper_timeout' => 10,
                    ],
                ],
                [
                    'id' => 'node_4',
                    'type' => 'action',
                    'label' => 'AI Content Writer',
                    'x' => 650,
                    'y' => 200,
                    'data' => [
                        'model' => 'gemma3:latest',
                        'system_prompt' => 'You are a professional tech journalist. Write comprehensive, engaging articles based on the provided content.',
                    ],
                ],
                [
                    'id' => 'node_5',
                    'type' => 'action',
                    'label' => 'Format Article Content',
                    'x' => 850,
                    'y' => 200,
                    'data' => [
                        'model' => 'gemma3:latest',
                    ],
                ],
                [
                    'id' => 'node_6',
                    'type' => 'action',
                    'label' => 'Translate Content',
                    'x' => 1050,
                    'y' => 200,
                    'data' => [
                        'translate_source_lang' => 'en',
                        'translate_target_langs' => 'fr,es,de,it',
                        'translate_title' => 'Daily Tech Digest',
                        'model' => 'gemma3:latest',
                    ],
                ],
                [
                    'id' => 'node_7',
                    'type' => 'action',
                    'label' => 'Save Article',
                    'x' => 1250,
                    'y' => 200,
                    'data' => [
                        'article_title' => 'Daily Tech Digest',
                        'article_status' => 'draft',
                        'article_locale' => 'en',
                    ],
                ],
            ],
            'connections' => [
                [
                    'from' => 'node_1',
                    'to' => 'node_2',
                    'mapping' => ['topic' => 'query'],
                ],
                [
                    'from' => 'node_2',
                    'to' => 'node_3',
                    'mapping' => ['results' => 'url'],
                ],
                [
                    'from' => 'node_3',
                    'to' => 'node_4',
                    'mapping' => ['content' => 'prompt'],
                ],
                [
                    'from' => 'node_4',
                    'to' => 'node_5',
                    'mapping' => ['response' => 'content'],
                ],
                [
                    'from' => 'node_5',
                    'to' => 'node_6',
                    'mapping' => ['content' => 'content'],
                ],
                [
                    'from' => 'node_6',
                    'to' => 'node_7',
                    'mapping' => ['*' => 'content'],
                ],
            ],
        ];

        Workflow::updateOrCreate(
            ['name' => 'Article Generator'],
            [
                'user_id' => $admin ? $admin->id : 1,
                'website_id' => null,
                'trigger_type' => 'manual',
                'is_active' => true,
                'schema' => $schema,
            ]
        );

        $this->command->info('Article Generator Workflow seeded successfully.');
    }
}
