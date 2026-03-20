<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Article;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;

class ArticleController extends Controller
{
    public function show(Article $article)
    {
        $article->increment('views');
        $isArticleFavoritedByUser = false;
        $article->load(['comments.user', 'user', 'favoritedUsers']);

        if (auth()->check()) {
            $isArticleFavoritedByUser = $article->favoritedByUser(auth()->user());
        }

        return view('articles.detail', [
            'article' => $article,
            'comments' => $article->comments()->latest()->get(),
            'favorite_count' => $article->favoritedUsers->count(),
            'is_favorited' => $isArticleFavoritedByUser,
            'page_title' => Str::words($article->translation(App::getLocale())->title, 40, '').' —',
        ]);
    }

    public function showPage($slug)
    {
        // 1. Find Translation by Slug
        $translation = \App\Domains\Publishing\Models\ArticleTranslation::where('slug', $slug)->firstOrFail();

        // 2. Get Article and Check Type
        $article = $translation->article;

        $article->increment('views');

        // 3. Dispatch to View based on Type
        $view = 'articles.detail'; // Default (Post)

        switch ($article->type) {
            case 'page':
                $view = 'pages.show';
                break;
            case 'product':
                $view = 'products.show';
                break;
            case 'docs':
                $view = 'docs.show';
                break;
            case 'post':
            default:
                $view = 'articles.detail';
                break;
        }

        // 4. Render
        return view($view, [
            'article' => $article,
            'translation' => $translation,
            'page_title' => $translation->title.' —',
            'navbar_active' => $slug,
            'is_favorited' => auth()->check() ? $article->favoritedByUser(auth()->user()) : false,
            // Add comments/favorites for posts/products if needed
            'comments' => $article->comments()->latest()->get(),
            'favorite_count' => $article->favoritedUsers->count(),
        ]);
    }

    public function shopIndex()
    {
        $products = Article::where('type', 'product')
            ->where('is_public', true)
            ->with('translations')
            ->latest()
            ->paginate(12);

        return view('shop.index', [
            'products' => $products,
            'page_title' => 'Shop —',
        ]);
    }
}
