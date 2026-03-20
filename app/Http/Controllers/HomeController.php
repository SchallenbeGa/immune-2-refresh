<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Tag;
use Illuminate\Support\Str;

class HomeController extends Controller
{
    public function index()
    {
        // FSE Check: Load 'home' article
        $lang = app()->getLocale();
        $translation = \App\Domains\Publishing\Models\ArticleTranslation::where('slug', 'home')
            ->where('lang', $lang)
            ->first();

        if ($translation && $translation->article) {
            return view('pages.show', [
                'article' => $translation->article,
                'translation' => $translation,
            ]);
        }

        return view('home.index', [
            'page_title' => text('home_page_title', default: 'home —'),
            'navbar_active' => 'home',
        ]);
    }

    public function yourFeed()
    {
        return view('home.index', [
            'personal' => true,
            'page_title' => text('your_feed_page_title', 'Your feed —'),
        ]);
    }

    public function recipeFeed()
    {
        return view('home.index', [
            'recipe' => true,
            'page_title' => text('recipe_page_title', 'Recipes —'),
        ]);
    }

    public function tags(Tag $tag)
    {
        return view('home.index', [
            'tag' => $tag,
            'page_title' => Str::words($tag->name, 40, '').' —',
        ]);
    }
}
