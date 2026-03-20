<?php

namespace App\Http\Controllers\HTMX;

use App\Domains\Commerce\Models\Product;
use App\Domains\Publishing\Models\Article;
use App\Domains\Publishing\Models\Notebook;
use App\Domains\Publishing\Models\Tag;
use App\Domains\Trading\Models\Symbol;
use App\Domains\Trading\Models\Trade;
use App\Http\Controllers\Controller;
use App\Support\Helpers;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class HTMXHomeController extends Controller
{
    /**
     * Home index
     */
    public function index()
    {
        $cacheKey = 'feed_navbar_items_'.app()->getLocale().'_'.(auth()->check() ? 'auth' : 'guest');
        $feedNavbarItems = Cache::remember($cacheKey, 60, fn () => Helpers::feedNavbarItems());

        return view('components.navbar', ['navbar_active' => 'home'])
            .view('home.partials.index')
            .view('home.partials.feed-navigation', ['feedNavbarItems' => $feedNavbarItems]);
    }

    /**
     * Favorite an article (per-user, no cache)
     */
    public function favorite(Article $article)
    {
        if (auth()->guest()) {
            return Helpers::redirectToSignIn();
        }

        $isFavorited = $article->toggleUserFavorite(auth()->user());

        return view('home.partials.article-favorite-button', [
            'article' => $article,
            'favorite_count' => $article->favoritedUsers->count(),
            'is_favorited' => $isFavorited,
        ]);
    }

    /**
     * Global feed
     */
    public function globalFeed()
    {
        $page = request()->page ?? 1;

        $articles = Article::visibleTo(auth()->user())
            ->with(['user:id,name', 'tags:id,name'])
            ->select('id', 'user_id', 'created_at', 'is_public', 'views')
            ->latest()
            ->paginate(8);

        $cacheKey = 'feed_navbar_items_'.app()->getLocale().'_'.(auth()->check() ? 'auth' : 'guest');
        $feedNavbarItems = Cache::remember($cacheKey, 60, fn () => Helpers::feedNavbarItems());
        $feedNavbarItems['global']['is_active'] = true;

        return view('home.partials.post-preview', ['articles' => $articles])
            .view('home.partials.pagination', ['paginator' => $articles, 'page_number' => $page])
            .view('home.partials.feed-navigation', ['feedNavbarItems' => $feedNavbarItems])
            .view('components.htmx.head', ['page_title' => '']);
    }

    public function globalProduct()
    {
        $page = request()->page ?? 1;

        $products = Cache::remember("global_product_feed_page_{$page}", 5, function () {
            return Product::visibleTo(auth()->user())
                ->with(['user:id,name', 'tags:id,name'])
                ->select('id', 'user_id', 'created_at', 'is_public', 'views')
                ->latest()
                ->paginate(8);
        });

        $cacheKey = 'feed_navbar_items_'.app()->getLocale().'_'.(auth()->check() ? 'auth' : 'guest');
        $feedNavbarItems = Cache::remember($cacheKey, 60, fn () => Helpers::feedNavbarItems());
        $feedNavbarItems['global']['is_active'] = true;

        return view('home.partials.product-preview', ['products' => $products])
            .view('home.partials.pagination', ['paginator' => $products, 'page_number' => $page])
            .view('home.partials.feed-navigation', ['feedNavbarItems' => $feedNavbarItems])
            .view('components.htmx.head', ['page_title' => '']);
    }

    /**
     * Your personalized feed (per-user)
     */
    public function yourFeed()
    {
        if (auth()->guest()) {
            return Helpers::redirectToSignIn();
        }

        $userId = auth()->id();
        $page = request()->page ?? 1;

        $articles = Cache::remember("your_feed_user_{$userId}_page_{$page}", 5, function () use ($userId) {
            return Article::visibleTo(auth()->user())
                ->with(['user:id,name', 'tags:id,name'])
                ->whereHas('favoritedUsers', fn ($q) => $q->where('id', $userId))
                ->select('id', 'title', 'description', 'slug', 'user_id', 'created_at', 'is_public', 'views')
                ->latest()
                ->paginate(8);
        });

        $cacheKey = 'feed_navbar_items_'.app()->getLocale().'_'.(auth()->check() ? 'auth' : 'guest');
        $feedNavbarItems = Cache::remember($cacheKey, 60, fn () => Helpers::feedNavbarItems());
        $feedNavbarItems['personal']['is_active'] = true;

        return view('home.partials.post-preview', ['articles' => $articles])
            .view('home.partials.pagination', ['paginator' => $articles, 'page_number' => $page])
            .view('home.partials.feed-navigation', ['feedNavbarItems' => $feedNavbarItems])
            .view('components.htmx.head', ['page_title' => '']);
    }

    /**
     * Trade feed
     */
    public function tradeFeed()
    {
        $trades = Cache::remember('latest_trades', 5, function () {
            $trades = Trade::orderBy('updated_at', 'DESC')->limit(5)->get();

            foreach ($trades as $trade) {
                $symbol = Symbol::find($trade->symbol_id);
                $trade->name = $symbol?->name;
            }

            return $trades;
        });

        $cacheKey = 'feed_navbar_items_'.app()->getLocale().'_'.(auth()->check() ? 'auth' : 'guest');
        $feedNavbarItems = Cache::remember($cacheKey, 60, fn () => Helpers::feedNavbarItems());
        $feedNavbarItems['trade']['is_active'] = true;

        return view('home.partials.trade-preview', ['trades' => $trades]);
    }

    /**
     * Recipe feed
     */
    public function recipeFeed()
    {
        $cacheKey = 'feed_navbar_items_'.app()->getLocale().'_'.(auth()->check() ? 'auth' : 'guest');
        $feedNavbarItems = Cache::remember($cacheKey, 60, fn () => Helpers::feedNavbarItems());
        $feedNavbarItems['recipe']['is_active'] = true;

        $notebooks = Cache::remember('recipe_notebooks', 30, function () {
            return Notebook::where('name', 'recettes')->with([
                'sections' => fn ($q) => $q->orderBy('position'),
                'sections.articles' => fn ($q) => $q->orderBy('position'),
            ])->orderBy('position')->get();
        });

        if ($notebooks->isEmpty() || $notebooks->first()->sections->isEmpty() || $notebooks->first()->sections->first()->articles->isEmpty()) {
            return view('home.partials.recipe')
                .view('home.partials.feed-navigation', ['feedNavbarItems' => $feedNavbarItems]);
        }

        $article = $notebooks->first()->sections->first()->articles->first();
        $isFavorited = auth()->check() ? $article->favoritedByUser(auth()->user()) : false;

        return view('home.partials.recipe', [
            'notebooks' => $notebooks,
            'article' => $article,
            'favorite_count' => $article->favoritedUsers->count(),
            'is_favorited' => $isFavorited,
        ]).view('home.partials.feed-navigation', ['feedNavbarItems' => $feedNavbarItems]);
    }

    /**
     * Article preview (per-article)
     */
    public function articlePreview(Article $article)
    {
        $article->load(['tags', 'favoritedUsers', 'user.followers']);

        $isFavorited = auth()->check() ? $article->favoritedByUser(auth()->user()) : false;

        return view('home.partials.article-preview', [
            'article' => $article,
            'favorite_count' => $article->favoritedUsers->count(),
            'is_favorited' => $isFavorited,
        ]);
    }

    /**
     * Light feed
     */
    public function lightFeed()
    {
        $page = request()->page ?? 1;

        $articles = Cache::remember("light_feed_page_{$page}", 5, function () {
            return Article::visibleTo(auth()->user())
                ->with(['user', 'tags', 'favoritedUsers'])
                ->latest()
                ->paginate(5);
        });

        return view('home.partials.post-preview-light', ['articles' => $articles]);
    }

    /**
     * Tag feed
     */
    public function tagFeed(Tag $tag)
    {
        $page = request()->page ?? 1;

        $articles = Cache::remember("tag_feed_{$tag->id}_page_{$page}", 5, function () use ($tag) {
            return Article::visibleTo(auth()->user())
                ->with(['tags', 'favoritedUsers'])
                ->whereHas('tags', fn ($q) => $q->where('id', $tag->id))
                ->paginate(5);
        });

        $cacheKey = 'feed_navbar_items_'.app()->getLocale().'_'.(auth()->check() ? 'auth' : 'guest');
        $feedNavbarItems = Cache::remember($cacheKey, 60, fn () => Helpers::feedNavbarItems());
        $feedNavbarItems['tag'] = [
            'title' => $tag->name,
            'is_active' => true,
            'hx_get_url' => '/htmx/tag-feed',
            'hx_push_url' => '/tag-feed/'.$tag->name,
        ];

        return view('home.partials.post-preview', ['articles' => $articles])
            .view('home.partials.pagination', ['paginator' => $articles, 'page_number' => $page])
            .view('home.partials.feed-navigation', ['feedNavbarItems' => $feedNavbarItems])
            .view('components.htmx.head', ['page_title' => Str::words($tag->name, 40, '').' —']);
    }

    /**
     * Tag list
     */
    public function tagList()
    {
        $popularTags = Cache::remember('popular_tags', 60, fn () => Tag::get());

        if ($popularTags->isEmpty()) {
            return '';
        }

        return view('home.partials.tag-item-list', ['popularTags' => $popularTags]);
    }
}
