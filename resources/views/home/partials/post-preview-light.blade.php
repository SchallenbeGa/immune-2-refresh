<div id="feed-post-preview-light" hx-swap-oob="true">
  <h3 class="center">{{text('latest_articles')}}</h3>
  @forelse ($articles as $article)
    @php
      $translation = $article->translation(App::getLocale());
    @endphp
    @if($translation)
      <a href="/articles/{{ $translation->slug }}" hx-push-url="/articles/{{ $translation->slug }}"
        hx-get="/htmx/articles/{{ $translation->slug }}" hx-target="#app-body" class="scroll-top preview-link"
        style="margin: 0 1.5rem 0 .3rem;">
        <div class="post-preview">
          <div class="post-meta">
            <div class="info">
              <span>{{ $article->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}</span>
              <span style="opacity: 0.7; font-size: 0.9em; margin-left: 5px;">• {{ $article->views }} views</span>
            </div>
          </div>
          <p style="margin-left:0.6rem"> {{ $translation->description }}</p>
        </div>
      </a>
      <hr>
    @endif
  @empty
    <div class="post-preview">
      <div class="alert alert-warning" role="alert">
        {{text("no_articles_found")}}
      </div>
    </div>
  @endforelse
</div>