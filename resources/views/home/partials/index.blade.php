@section('title', text('homepage_meta_title', 'Gabriel0 – Ideas, Tech, and Innovation'))
@section('meta_description', text('homepage_meta_description', 'Explore insights, projects, and updates from Gabriel0 – a hub for developers and creators.'))

@php
  $wrapperClass = 'home-page';
  $containerClass = 'container page';
@endphp

<div class="{{ $wrapperClass }}">

</div>

<div class="{{ $containerClass }}">
  <div class="row">

    <div class="col-md-9">
      <section aria-labelledby="latest-posts">

        <div class="feed-toggle">
          <ul id="feed-navigation" class="nav nav-pills outline-active"></ul>
        </div>

        <div id="feed-post-preview" hx-trigger="load" @if (isset($tag))
          hx-get="/htmx/home/tag-feed/{{ $tag->name }}{{ isset(request()->page) ? '?page=' . request()->page : '' }}"
        @elseif(isset($recipe))
          hx-get="/htmx/home/recipe-feed{{ isset(request()->page) ? '?page=' . request()->page : '' }}" @else
          hx-get="/htmx/home/global-feed{{ isset(request()->page) ? '?page=' . request()->page : '' }}" @endif>
        </div>

      </section>
    </div>

    <aside class="col-md-3" aria-label="Sidebar">
      <div class="sidebar">
        {{-- Sidebar content --}}
        @auth
          <section class="mb-4">
            <button onclick="openWordGame()" class="btn mt-1">
              bored?
            </button>

            <button onclick="openWordMatchGame()" class="btn mt-1">
              match words!
            </button>



            @include('components.word-game')
            @include('components.word-match-game')

          </section>
        @endauth
        <a href="{{ route('flashcards.index') }}" class="btn mt-1" style="display: block; text-decoration: none;">
          📚 flashcards
        </a>
        <a href="{{ route('writing-game.index') }}" class="btn mt-1" style="display: block; text-decoration: none;">
          ✍️ writing game
        </a>
        @if(auth()->check() && auth()->user()->role >= 3)
          <a href="{{ route('admin.code-review.index') }}" class="btn mt-1"
            style="display: block; text-decoration: none;">
            🧑‍💻 code review
          </a>
        @endif
        <a href="/docs.html" class="btn mt-1" style="display: block; text-decoration: none;">
          📚 docs
        </a>
        <section>
          <div id="popular-tag-list" class="tag-list" hx-trigger="load" hx-get="/htmx/home/tag-list"></div>
        </section>
        <section class="mt-4">
          <h3 class="h6">{{ text('about_title') }}</h3>
          <p>{{ text('about_intro') }}
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="30" viewBox="0 0 64 96" fill="none">
              <!-- Pot -->
              <rect x="20" y="70" width="24" height="20" fill="#8B5E3C" rx="2" />
              <!-- Soil -->
              <rect x="22" y="65" width="20" height="5" fill="#5C4033" rx="1" />
              <!-- Stem -->
              <rect x="30" y="30" width="4" height="35" fill="#3B7A57" />
              <!-- Leaves -->
              <path d="M32 30 C42 20, 52 40, 32 40 C12 40, 22 20, 32 30" fill="#4CAF50" />
            </svg>
          </p>
          <p>{{ text('about_description') }}</p>
          <p>{{ text('about_github') }} <a target="_BLANK" href="https://github.com/SchallenbeGa">GitHub</a></p>
        </section>



        <section>
          <!-- <div id="feed-post-preview-light" hx-trigger="load" hx-indicator="#spinner"
            hx-get="/htmx/home/light-feed{{ isset(request()->page) ? '?page=' . request()->page : '' }}">
          </div> -->

        </section>

        <hr>
        @if(Auth::check())
          {{-- No ads for premium users --}}


        @else
          <x-ad-slot slot="myHomePageBanner" />
        @endif

      </div>
    </aside>
  </div>
</div>

{{-- JSON-LD Schema Markup --}}
<script type="application/ld+json">
{
    "@context": "https://schema.org",
    "@type": "WebSite",
    "name": "Gabriel0",
    "url": "https://gabriel0.com",
    "description": "{{ text('homepage_meta_description', 'A space for ideas, projects, and creative discussions by Gabriel0.') }}",
    "publisher": {
        "@type": "Person",
        "name": "Gabriel"
    }
}
</script>