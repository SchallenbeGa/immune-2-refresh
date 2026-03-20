@php
    // Allow user overrides but provide "cooler" defaults
    $feedWrapperClass = $site_settingss['feed_wrapper_class'] ?? '';
    // Default to a responsive grid instead of flex
    $feedWrapperStyle = $site_settingss['feed_wrapper_style'] ?? 'display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 2rem; padding: 1rem;';
    $feedCardClass = $site_settingss['feed_card_class'] ?? 'post-card';
    $feedEmptyHtml = $site_settingss['feed_empty_html'] ?? '<div class="empty-state"><h2>' . text('feed_empty_heading', 'No articles are here... yet.') . '</h2><p>' . text('feed_empty_subtext', 'Check back soon for more content!') . '</p></div>';
    $showPrivacy = !empty($site_settingss['feed_show_privacy_icon']) && $site_settingss['feed_show_privacy_icon'] == 1;
@endphp

<div id="feed-post-preview"
     style="{{ $feedWrapperStyle }}"
     class="{{ $feedWrapperClass }}"
     hx-swap-oob="true">
     
    {{-- Pagination at the top, spanning all columns --}}
    <div style="grid-column: 1 / -1; width: 100%;"><nav id="feed-pagination"></nav></div>

  @forelse ($articles as $article)
    @php
      $translation = $article->translation(app()->getLocale());
    @endphp
    @if($translation)
    <div
    class="col-post"
    style="--delay: {{ $loop->index * 0.1 }}s"
         hx-push-url="/articles/{{ $translation->slug }}"
         hx-get="/htmx/articles/{{ $translation->slug }}"
         hx-target="#app-body">

        <div class="{{ $feedCardClass }}">
            <div class="post-content">
                <div class="post-meta">
                    <span class="date">{{ $article->created_at->locale(app()->getLocale())->translatedFormat('M j, Y') }}</span>
                    <span class="views" style="margin-left: 8px; opacity: 0.7; font-size: 0.8em;">• {{ $article->views ?? 0 }} views</span>
                    @if($showPrivacy)
                        <span class="privacy-icon">
                            @if($article->is_public) 🌍 @else 🔒 @endif
                        </span>
                    @endif
                    
                    <div class="favorite-wrapper">
                        @include('home.partials.article-favorite-button', [
                            'article' => $article,
                            'favorite_count' => $article->favoritedUsers->count(),
                            'is_favorited' => auth()->user() ? $article->favoritedByUser(auth()->user()) : false
                        ])
                    </div>
                </div>
                
                <h3 class="post-title">{{ $translation->title }}</h3>
                
                <p class="post-excerpt">
                    {{ Str::limit($translation->description, 120) }}
                </p>

                <div class="post-tags">
                    @foreach ($article->tags as $tag)
                        <span class="tag">#{{ $tag->name }}</span>
                    @endforeach
                </div>
            </div>
            
            <div class="post-footer">
               <span class="read-more">&rarr;</span>
            </div>
        </div>
    </div>
    @endif
  @empty
    <div style="grid-column: 1 / -1; display: flex; justify-content: center; padding: 4rem;">
        <div class="alert alert-secondary" role="alert" style="text-align: center; max-width: 500px;">
             {!! $feedEmptyHtml !!}
        </div>
    </div>
  @endforelse
</div>

{{-- Styles for the cooler look --}}
<style>
    /* Animation Keyframes */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Column/Wrapper Animation */
    .col-post {
        opacity: 0; /* hidden by default for animation */
        animation: fadeInUp 0.6s cubic-bezier(0.2, 0.8, 0.2, 1) forwards;
        animation-delay: var(--delay);
        /* Ensure specificty doesn't break layout */
        height: 100%;
    }

    /* Card Styling */
    .post-card {
        background: var(--color-bg1, #ffffff);
        border-radius: 16px;
        overflow: hidden;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        /* Refined Shadow */
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
        border: 1px solid rgba(0,0,0,0.05);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    html[data-theme='dark'] .post-card {
        background: var(--color-bg2, #1f2937);
        border-color: rgba(255,255,255,0.05);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.2);
    }

    .col-post:hover .post-card {
        /* Lift effect handled by parent hover in post_transition but we refine it here */
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        border-color: var(--primary-color, #007bff);
    }
    
    html[data-theme='dark'] .col-post:hover .post-card {
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);
    }

    .post-content {
        padding: 1.5rem;
        flex-grow: 1;
    }

    .post-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.85rem;
        color: var(--color-text-muted, #6b7280);
        margin-bottom: 1rem;
    }

    .date {
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-size: 0.75rem;
    }

    .favorite-wrapper {
        margin-left: auto;
        padding-left: 10px;
    }

    .post-title {
        font-size: 1.25rem;
        font-weight: 700;
        line-height: 1.4;
        margin-bottom: 0.75rem;
        color: var(--color-text, #111827);
        /* Limit to 2 lines */
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
    
    html[data-theme='dark'] .post-title {
        color: var(--color-text-bright, #f3f4f6);
    }

    .post-excerpt {
        font-size: 0.95rem;
        line-height: 1.6;
        color: var(--color-text-muted, #4b5563);
        margin-bottom: 1.5rem;
        opacity: 0.9;
    }
    
    html[data-theme='dark'] .post-excerpt {
        color: #9ca3af;
    }

    .post-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-bottom: 1rem;
    }

    .tag {
        font-size: 0.75rem;
        padding: 0.25rem 0.6rem;
        background: var(--color-bg3, #f3f4f6);
        border-radius: 9999px; /* Pill shape */
        color: var(--color-text-muted, #4b5563);
        font-weight: 500;
    }
    
    html[data-theme='dark'] .tag {
        background: rgba(255,255,255,0.05);
        color: #d1d5db;
    }

    .post-footer {
        padding: 1rem 1.5rem;
        background: var(--color-bg3, #f9fafb);
        border-top: 1px solid rgba(0,0,0,0.03);
        display: flex;
        align-items: center;
        justify-content: flex-end;
    }
    
    html[data-theme='dark'] .post-footer {
        background: rgba(0,0,0,0.1);
        border-top-color: rgba(255,255,255,0.05);
    }

    .read-more {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--primary-color, #007bff);
        opacity: 0;
        transform: translateX(-10px);
        transition: all 0.2s ease;
    }

    .col-post:hover .read-more {
        opacity: 1;
        transform: translateX(0);
    }

    /* Custom overrides from settings */
    @if(!empty($site_settingss['feed_custom_css']))
        {!! $site_settingss['feed_custom_css'] !!}
    @endif
</style>

@if(!empty($site_settingss['feed_custom_js']))
    <script>
        try {
            const sandbox = new Function(`"use strict"; {!! $site_settingss['feed_custom_js'] !!}`);
            sandbox();
        } catch (err) {
            console.error('Mechanic feed JS error:', err);
        }
    </script>
@endif
