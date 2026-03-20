<div class="post-page" data-article-id="{{ $article->id }}">
  <script>
    window.ArticleMeta = {
      id: {{ $article->id }},
      title: @json($article->translation(App::getLocale())->title),
      slug: @json($article->translation(App::getLocale())->slug),
      description: @json($article->translation(App::getLocale())->description),
      is_public: {{ $article->is_public ? 'true' : 'false' }}
    };
  </script>

  <div class="banner">
    <div class="container text-center">

      <h1>
        {{ $article->translation(App::getLocale())->title }}
        
        <span id="audio-trigger" style="font-size: 0.6em; vertical-align: middle; cursor: pointer;">
             @php 
                $trans = $article->translation(App::getLocale()); 
                $audioPath = $trans ? $trans->audio_path : null;
                $videoPath = $trans ? $trans->video_path : null;
             @endphp
             
             @if(!$audioPath)
                 <i class="bi bi-headphones text-muted ml-2" 
                    hx-post="{{ route('article.audio.generate', $article->id) }}"
                    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                    hx-swap="outerHTML"
                    hx-target="#audio-player-container"
                    hx-indicator="#audio-spinner"
                    style="cursor: pointer;"
                    title="Generate Audio"></i>
                 <i id="audio-spinner" class="bi bi-arrow-repeat text-muted ml-2 htmx-indicator"></i>
             @endif

             {{-- Video button --}}
             @if(!$videoPath)
                 <i class="bi bi-camera-video text-muted ml-2" 
                    hx-post="{{ route('article.video.generate', $article->id) }}"
                    hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                    hx-swap="innerHTML"
                    hx-target="#video-player-container"
                    hx-indicator="#video-spinner"
                    style="cursor: pointer;"
                    title="Generate Highlight Video"></i>
                 <i id="video-spinner" class="bi bi-arrow-repeat text-muted ml-2 htmx-indicator"></i>
             @else
                 <i class="bi bi-camera-video-fill text-info ml-2" 
                    style="cursor: pointer;"
                    onclick="document.getElementById('video-player-container').scrollIntoView({behavior: 'smooth'})"
                    title="Watch Video"></i>
             @endif
        </span>
      </h1>

      <div id="audio-player-container" class="mb-3" style="max-width: 600px; margin: 0 auto; min-height: 10px;">
        @if($audioPath)
             <audio controls src="{{ $audioPath }}" class="w-100" style="height: 40px;"></audio>
        @endif
      </div>

      <div id="video-player-container" class="mb-3" style="max-width: 600px; margin: 0 auto;">
        @if($videoPath)
             <video controls class="w-100 rounded" style="max-height: 300px;">
                <source src="{{ $videoPath }}" type="video/mp4">
             </video>
             <div class="d-flex justify-content-between align-items-center mt-1">
                <div>
                  <a href="{{ $videoPath }}" download class="btn btn-sm btn-outline-info">
                      <i class="bi bi-download"></i> Download
                  </a>
                  @php
                      $basename = basename($videoPath);
                      preg_match('/_([a-f0-9\-]+)\.mp4$/', $basename, $matches);
                      $sessionId = $matches[1] ?? null;
                  @endphp
                  @if($sessionId)
                      <a href="{{ route('video-editor.editor', ['sessionId' => $sessionId]) }}" class="btn btn-sm btn-outline-secondary ms-2">
                          <i class="bi bi-pencil"></i> Edit Video
                      </a>
                  @endif
                </div>
                <small class="text-muted">Highlight Video</small>
             </div>
        @endif
      </div>

      <div class="post-meta">
        <div class="info">
          <span>{{ $article->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}
          </span>
          <span class="view-count">
            • {{ $article->views }} views
          </span>

        @if ($article->user->isSelf)
          <br>
          @include('articles.partials.edit-button', ['article' => $article])

          @include('articles.partials.delete-button', ['article' => $article])
        @endif
      </div>

    </div>
  </div>

  <div class="container">
    <div class="row page article">

      <div class="col-md-9 ck-content">
        @php
          $translation = $article->translation(App::getLocale());
          // If content JSON exists, render via builder (visual editor enabled)
          // Otherwise fall back to static HTML body
          if ($translation->content) {
            $blocks = is_array($translation->content) ? $translation->content : json_decode($translation->content, true);
            echo view('articles.builder', ['blocks' => $blocks])->render();
          } else {
            echo $translation->body;
          }
        @endphp
      </div>
      <div class="col-md-3 m-t-2 light-feed">
        <hr>
        <div id="feed-post-preview-light" hx-trigger="load" hx-indicator="#spinner"
          hx-get="/htmx/home/light-feed{{ isset(request()->page) ? '?page=' . request()->page : '' }}"></div>
      </div>
    </div>
    <hr />

    <div class="post-actions center">
      <div class="post-meta">
        <div hx-trigger="load, every 30s"
          hx-get="/htmx/articles/{{ $article->translation(app::getLocale())->slug }}/comments"></div>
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
  </div>

</div>