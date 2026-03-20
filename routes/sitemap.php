<?php

use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', function () {
    $urls = [
        [
            'loc' => url('/'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '1.0',
        ],
        [
            'loc' => url('/sign-in'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => '0.5',
        ],
        [
            'loc' => url('/sign-up'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => '0.5',
        ],
        [
            'loc' => url('/flashcards'),
            'lastmod' => now()->toAtomString(),
            'changefreq' => 'monthly',
            'priority' => '0.5',
        ],
    ];

    $posts = \App\Domains\Publishing\Models\ArticleTranslation::all();
    foreach ($posts as $post) {
        $urls[] = [
            'loc' => route('article.show', $post->slug),
            'lastmod' => $post->updated_at->toAtomString(),
            'changefreq' => 'weekly',
            'priority' => '0.7',
        ];
    }

    $tags = \App\Domains\Publishing\Models\Tag::all();
    foreach ($tags as $tag) {
        $urls[] = [
            'loc' => route('tag-feed', $tag->name),
            'lastmod' => $tag->updated_at->toAtomString(),
            'changefreq' => 'weekly',
            'priority' => '0.6',
        ];
    }

    $sitemap = view('sitemap', compact('urls'))->render();

    return Response::make($sitemap, 200, ['Content-Type' => 'application/xml']);
});
