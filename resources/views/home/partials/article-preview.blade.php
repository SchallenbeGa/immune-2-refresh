<div class="row post-page">
    <div class="banner">
        <div class="container text-center">

            <h1>{{ $article->translation(App::getLocale())->title }}</h1>

            <div class="post-meta">
                <div class="info">
                    <span>{{ $article->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}</span>
                </div>
                @if ($article->user->isSelf)
                    <br>
                    @include('articles.partials.edit-button', ['article' => $article])
                    @include('articles.partials.delete-button', ['article' => $article])
                @endif
            </div>
        </div>
    </div>
    <div class="container page article col-md-9">

        <div class="post-content">
            <div class="ck-content">
                {!! $article->translation(App::getLocale())->body !!}
            </div>
        </div>
        <hr />
        <div class="post-actions">
            <div class="post-meta">
                <div hx-trigger="load, every 30s"
                    hx-get="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}/comments"></div>
                @if ($article->user->isSelf)

                    @include('articles.partials.edit-button', ['article' => $article])

                    @include('articles.partials.delete-button', ['article' => $article])

                @else
                    @include('articles.partials.favorite-button', [
                        'show_text' => true,
                        'favorite_count' => $favorite_count,
                        'is_favorited' => $is_favorited
                    ])

                @endif
            </div>
        </div>
    </div>
