<div id="user-post-preview" hx-swap-oob="true">
  @forelse ($articles as $article)
    <div class="post-preview user-post-preview">
      <div class="post-meta">
        <a href="/users/{{ $article->user->username }}"
          hx-push-url="/users/{{ $article->user->username }}"
           hx-get="/htmx/users/{{ $article->user->username }}"
          hx-target="#app-body"
        >
        
        </a>
        <div class="info">
         
          <span >{{ $article->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}
          </span>
        </div>
    
        @include('users.partials.favorite-button', [
          'favorite_count' => $article->favoritedUsers->count(),
          'is_favorited' => auth()->user() ? $article->favoritedByUser(auth()->user()) : false
        ])
    
      </div>
      <a href="/articles/{{ $article->translation(App::getLocale())->slug }}"
        hx-push-url="/articles/{{ $article->translation(App::getLocale())->slug }}"
         hx-get="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}"
        hx-target="#app-body"
        class="preview-link"
      >
        <h1>{{ $article->translation(App::getLocale())->title }}</h1>
        <p>{{ $article->translation(App::getLocale())->description }}</p>

        <div>

          <ul class="tag-list">
            @foreach ($article->tags as $tag)
              <li class="tag-default tag-pill tag-outline">{{ $tag->name }}</li>
            @endforeach
          </ul>
        </div>
      </a>
    </div>
  @empty
  <div class="post-preview">
    <div class="alert alert-warning" role="alert">
    {{text("no_articles_found")}}
    </div>
  </div>
  @endforelse
</div>