<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use Illuminate\Database\Seeder;

class HomeArticleSeeder extends Seeder
{
    public function run()
    {
        $userId = \App\Domains\Identity\Models\User::first()->id ?? 1;

        // JSON Layout for Home Page
        $content = [
            // 1. Hero Section
            [
                'type' => 'section',
                'props' => [
                    'padding' => 'py-20',
                    'background' => 'bg-dark text-white',
                    'container' => 'container',
                    'style' => 'background: linear-gradient(135deg, #1a1a1a 0%, #0d0d0d 100%);',
                ],
                'content' => [
                    [
                        'type' => 'header',
                        'props' => ['level' => 'h1', 'content' => 'Build Improved Websites.', 'align' => 'text-center'],
                    ],
                    [
                        'type' => 'header',
                        'props' => ['level' => 'h3', 'content' => 'The only zero-code platform you need.', 'align' => 'text-center', 'class' => 'text-muted font-light mb-8'],
                    ],
                    // Button Block (simulated with HTML for now until block exists)
                    [
                        'type' => 'raw', // Or custom HTML block
                        'props' => ['content' => '<div class="text-center"><a href="/shop" class="btn btn-primary btn-lg px-5 py-3 rounded-pill font-bold shadow-lg transform hover:scale-105 transition-all">Get Started</a></div>'],
                    ],
                ],
            ],
            // 2. Features Grid
            [
                'type' => 'section',
                'props' => ['padding' => 'py-16', 'background' => 'bg-white', 'container' => 'container'],
                'content' => [
                    [
                        'type' => 'header',
                        'props' => ['level' => 'h2', 'content' => 'Everything you need.', 'align' => 'text-center mb-12'],
                    ],
                    [
                        'type' => 'columns',
                        'props' => ['gap' => 'g-5', 'align' => 'align-items-start'], // 3 Columns
                        'content' => [
                            // Column 1
                            [
                                'type' => 'column',
                                'content' => [
                                    ['type' => 'header', 'props' => ['level' => 'h4', 'content' => '🚀 Fast Performance']],
                                    ['type' => 'paragraph', 'props' => ['content' => 'Optimized for speed with built-in caching and asset minification.']],
                                ],
                            ],
                            // Column 2
                            [
                                'type' => 'column',
                                'content' => [
                                    ['type' => 'header', 'props' => ['level' => 'h4', 'content' => '🎨 Visual Editor']],
                                    ['type' => 'paragraph', 'props' => ['content' => 'Edit your entire site visually without touching a line of code.']],
                                ],
                            ],
                            // Column 3
                            [
                                'type' => 'column',
                                'content' => [
                                    ['type' => 'header', 'props' => ['level' => 'h4', 'content' => '🛒 Built-in Commerce']],
                                    ['type' => 'paragraph', 'props' => ['content' => 'Start selling products immediately with our integrated shop system.']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            // 3. CTA Section
            [
                'type' => 'section',
                'props' => ['padding' => 'py-20', 'background' => 'bg-base-200', 'container' => 'container'],
                'content' => [
                    [
                        'type' => 'header',
                        'props' => ['level' => 'h2', 'content' => 'Ready to launch?', 'align' => 'text-center'],
                    ],
                    [
                        'type' => 'raw',
                        'props' => ['content' => '<div class="text-center mt-6"><a href="/sign-up" class="btn btn-outline-primary btn-lg">Create Account</a></div>'],
                    ],
                ],
            ],
        ];

        // Create or Update 'home' Article
        $article = Article::firstOrCreate(
            ['type' => 'page', 'user_id' => $userId],
            ['is_public' => true, 'position' => 0]
        );

        // Update main attributes to ensure it's a page type
        $article->update(['type' => 'page']);

        // Create Translation
        ArticleTranslation::updateOrCreate(
            [
                'article_id' => $article->id,
                'lang' => 'en', // default lang
            ],
            [
                'slug' => 'home',
                'title' => 'Home Page',
                'description' => 'The main landing page.',
                'content' => json_encode($content), // Save JSON blocks
                'body' => '', // Empty body as we use blocks
            ]
        );

        $this->command->info('Home Page Seeded with FSE Blocks.');
    }
}
