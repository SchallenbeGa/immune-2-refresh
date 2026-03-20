<?php

namespace App\Http\Controllers\HTMX;

use App\Domains\Identity\Models\User;
use App\Domains\Publishing\Models\Article;
use App\Http\Controllers\Controller;
use App\Http\Requests\ArticlePostCommentRequest;
use App\Support\Helpers;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class HTMXArticleController extends Controller
{
    public function show(Article $article)
    {
        $locale = App::getLocale();

        // Cache the article with necessary relationships
        $article = Cache::remember("article_{$article->id}_locale_{$locale}", 3600, function () use ($article) {
            return $article->load(['tags', 'user']);
        });

        // Cache the body with oEmbed conversion
        $article->body = Cache::remember("article_body_iframe_{$article->id}_locale_{$locale}", 3600, function () use ($article, $locale) {
            return $this->convertOembedToIframe($article->translation($locale)->body);
        });

        // Cache favorite count
        $favorite_count = Cache::remember("article_{$article->id}_favorites", 3600, function () use ($article) {
            return $article->favoritedUsers()->count();
        });

        // Check if the article is favorited by current user
        $is_favorited = false;
        if (auth()->check()) {
            $userId = auth()->id();
            // Only query existence rather than fetching entire collection
            $is_favorited = $article->favoritedUsers()->where('user_id', $userId)->exists();
        }

        return view('articles.partials.show', [
            'article' => $article,
            'favorite_count' => $favorite_count,
            'is_favorited' => $is_favorited,
        ])
            ->withView('components.navbar', ['navbar_active' => ''])
            ->withView('components.htmx.head', [
                'page_title' => Str::words($article->translation($locale)->title, 40, '').' —',
            ]);
    }

    public function favorite(Article $article)
    {
        if (auth()->guest()) {
            return Helpers::redirectToSignIn();
        }

        $isFavorited = $article->toggleUserFavorite(auth()->user());

        return view('articles.partials.favorite-button', [
            'article' => $article,
            'favorite_count' => $article->favoritedUsers->count(),
            'is_favorited' => $isFavorited,
            'oob_swap' => true,
        ]);
    }

    public function follow(User $user)
    {
        if (auth()->guest()) {
            return Helpers::redirectToSignIn();
        }

        $isFollowed = auth()->user()->toggleFollowUser($user);

        return view('articles.partials.follow-button', [
            'user' => $user,
            'is_followed' => $isFollowed,
            'follower_count' => $user->followers->count(),
            'oob_swap' => true,
        ]);
    }

    public function comments(Article $article)
    {
        $article->load(['comments.user']);

        return view('articles.partials.comments-wrapper', [
            'article' => $article,
            'comments' => $article->comments()->latest()->get(),
        ]);
    }

    public function postComment(Article $article, ArticlePostCommentRequest $request)
    {
        $comment = $article->comments()->create([
            'user_id' => auth()->id(),
            'body' => $request->validated('comment'),
        ]);

        return view('articles.partials.comment-card', [
            'comment' => $comment,
        ])
            ->withView('articles.partials.comment-form', [
                'article' => $article,
                'oob_swap' => true,
            ]);
    }

    public function delete(Article $article)
    {
        if (auth()->guest()) {
            return Helpers::redirectToSignIn();
        }

        if ($article->user_id !== auth()->id() && auth()->user()->role < 2) {
            return Helpers::redirectToHome();
        }

        $article->delete();

        return response()
            ->view('home.partials.index', [
                'view' => 'components.navbar',
                'navbar_active' => 'home',
            ])
            ->header('HX-Push-Url', route('home'));
    }

    private function convertOembedToIframe(string $body): string
    {
        return preg_replace_callback(
            '/<oembed url="([^"]+)"><\/oembed>/i',
            function ($matches) {
                $url = $matches[1];
                if (strpos($url, 'youtube.com') !== false || strpos($url, 'youtu.be') !== false) {
                    preg_match('/(?:v=|\/)([0-9A-Za-z_-]{11})/', $url, $idMatch);
                    $videoId = $idMatch[1] ?? null;
                    if ($videoId) {
                        return '<iframe width="560" height="315" src="https://www.youtube.com/embed/'.$videoId.'" frameborder="0" allowfullscreen></iframe>';
                    }
                }

                return '';
            },
            $body
        );
    }
}
