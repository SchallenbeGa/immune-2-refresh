<?php

namespace Database\Seeders;

use App\Domains\Intelligence\Models\Workflow;
use Illuminate\Database\Seeder;

class AdminUtilityWorkflowSeeder extends Seeder
{
    public function run()
    {
        $utilities = [
            [
                'name' => 'Import Translations',
                'type' => 'utility',
                'description' => 'Import translations from translations.json file.',
                'icon' => 'bi-file-earmark-arrow-up',
                'group' => 'System',
                'trigger_config' => [
                    'command' => 'import:translations',
                    'has_file_upload' => true,
                    'file_param' => '--file',
                    'file_extension' => '.json'
                ],
                'schema' => [
                    'nodes' => [
                        [
                            'id' => 'trigger_import_translations',
                            'type' => 'trigger',
                            'label' => 'Manual Trigger',
                            'position' => ['x' => 100, 'y' => 50],
                            'data' => [],
                        ],
                        [
                            'id' => 'action_artisan_translations',
                            'type' => 'action',
                            'label' => 'Artisan Command',
                            'position' => ['x' => 100, 'y' => 200],
                            'data' => [
                                'artisan_command' => 'import:translations',
                                'artisan_args' => '--file={{file_url}}'
                            ]
                        ]
                    ],
                    'connections' => [
                        [
                            'id' => 'conn_translations',
                            'from' => 'trigger_import_translations',
                            'to' => 'action_artisan_translations'
                        ]
                    ]
                ],
            ],
            [
                'name' => 'Generate Word Grids',
                'type' => 'utility',
                'description' => 'Generate word puzzle grids from words.json file.',
                'icon' => 'bi-grid-3x3-gap',
                'group' => 'Game',
                'trigger_config' => [
                    'command' => 'generate:word-grids',
                    'has_file_upload' => true,
                    'file_param' => '--file',
                    'file_extension' => '.json'
                ],
                'schema' => [
                    'nodes' => [
                        [
                            'id' => 'trigger_generate_grids',
                            'type' => 'trigger',
                            'label' => 'Manual Trigger',
                            'position' => ['x' => 100, 'y' => 50],
                            'data' => [],
                        ],
                        [
                            'id' => 'action_artisan_grids',
                            'type' => 'action',
                            'label' => 'Artisan Command',
                            'position' => ['x' => 100, 'y' => 200],
                            'data' => [
                                'artisan_command' => 'generate:word-grids',
                                'artisan_args' => '--file={{file_url}}'
                            ]
                        ]
                    ],
                    'connections' => [
                        [
                            'id' => 'conn_grids',
                            'from' => 'trigger_generate_grids',
                            'to' => 'action_artisan_grids'
                        ]
                    ]
                ],
            ],
            [
                'name' => 'Import Articles',
                'type' => 'utility',
                'description' => 'Import sample articles from ArticleSeeder.',
                'icon' => 'bi-file-earmark-plus',
                'group' => 'Content',
                'trigger_config' => [
                    'command' => 'import:article',
                    'has_file_upload' => true,
                    'file_param' => '--file',
                    'file_extension' => '.json',
                    'track_progress' => true,
                    'job_id_session_key' => 'import_job_id'
                ],
                'schema' => [
                    'nodes' => [
                        [
                            'id' => 'trigger_import_articles',
                            'type' => 'trigger',
                            'label' => 'Manual Trigger',
                            'position' => ['x' => 100, 'y' => 50],
                            'data' => [],
                        ],
                        [
                            'id' => 'action_artisan_articles',
                            'type' => 'action',
                            'label' => 'Artisan Command',
                            'position' => ['x' => 100, 'y' => 200],
                            'data' => [
                                'artisan_command' => 'import:article',
                                'artisan_args' => '--file={{file_url}}'
                            ]
                        ]
                    ],
                    'connections' => [
                        [
                            'id' => 'conn_articles',
                            'from' => 'trigger_import_articles',
                            'to' => 'action_artisan_articles'
                        ]
                    ]
                ],
            ],
            [
                'name' => 'Import Words & Levels',
                'type' => 'utility',
                'description' => 'Import words and generate levels from words.json.',
                'icon' => 'bi-journal-code',
                'group' => 'Game',
                'trigger_config' => [
                    'command' => 'import:words',
                    'has_file_upload' => true,
                    'file_param' => '--file',
                    'file_extension' => '.json',
                    'track_progress' => true,
                    'job_id_session_key' => 'import_job_id'
                ],
                'schema' => [
                    'nodes' => [
                        [
                            'id' => 'trigger_import_words',
                            'type' => 'trigger',
                            'label' => 'Manual Trigger',
                            'position' => ['x' => 100, 'y' => 50],
                            'data' => [],
                        ],
                        [
                            'id' => 'action_artisan_words',
                            'type' => 'action',
                            'label' => 'Artisan Command',
                            'position' => ['x' => 100, 'y' => 200],
                            'data' => [
                                'artisan_command' => 'import:words',
                                'artisan_args' => '--file={{file_url}}'
                            ]
                        ]
                    ],
                    'connections' => [
                        [
                            'id' => 'conn_words',
                            'from' => 'trigger_import_words',
                            'to' => 'action_artisan_words'
                        ]
                    ]
                ],
            ],
        ];

        foreach ($utilities as $data) {
            $data['trigger_type'] = 'manual';
            $data['user_id'] = 1; // Assign to admin

            Workflow::updateOrCreate(
                ['name' => $data['name'], 'type' => 'utility'],
                $data
            );
        }
    }
}
