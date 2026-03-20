<?php

namespace Database\Seeders;

use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\ArticleTranslation;
use Illuminate\Database\Seeder;

class HomePageSeeder extends Seeder
{
    public function run()
    {
        // Check if translation exists to find article
        $translation = ArticleTranslation::where('slug', 'home')->where('lang', 'en')->first();

        if ($translation) {
            $article = $translation->article;
            // Ensure type is page
            if ($article->type !== 'page') {
                $article->update(['type' => 'page']);
            }
        } else {
            $article = Article::create([
                'is_public' => true,
                'user_id' => 1,
                'type' => 'page',
            ]);
        }

        $blocks = [
            [
                'type' => 'section',
                'padding' => 'py-4',
                'background' => 'transparent',
                'content' => [
                    [
                        'type' => 'columns',
                        'columns' => [
                            // Column 1: Main Feed (75%)
                            [
                                'width' => 'col-md-9',
                                'content' => [
                                    [
                                        'type' => 'header',
                                        'content' => 'Latest Updates',
                                        'level' => 'h2',
                                    ],
                                    [
                                        'type' => 'feed',
                                        'feedType' => 'global',
                                    ],
                                ],
                            ],
                            // Column 2: Sidebar (25%)
                            [
                                'width' => 'col-md-3',
                                'content' => [
                                    // Widgets would go here
                                    [
                                        'type' => 'h3',
                                        'content' => 'About',
                                    ],
                                    [
                                        'type' => 'paragraph',
                                        'content' => 'Welcome to the new visual home page.',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        // Create English Translation
        ArticleTranslation::updateOrCreate(
            ['article_id' => $article->id, 'lang' => 'en'],
            [
                'title' => 'Home',
                'slug' => 'home',
                'content' => json_encode($blocks),
                'body' => view('articles.builder', ['blocks' => $blocks])->render(),
            ]
        );

        $this->command->info('Home Page Article seeded successfully.');
    }
}
