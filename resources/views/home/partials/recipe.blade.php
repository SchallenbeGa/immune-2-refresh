@php
    $feedWrapperClass = $site_settingss['feed_wrapper_class'] ?? '';
    $feedWrapperStyle = $site_settingss['feed_wrapper_style'] ?? 'display:flex;flex-wrap:wrap;';
    $feedCardStyle = $site_settingss['feed_card_style'] ?? 'flex: 0 0 25%;cursor:grab;';
    $feedCardClass = $site_settingss['feed_card_class'] ?? 'post-preview shadow-sm rounded';
    $feedEmptyHtml = $site_settingss['feed_empty_html'] ?? '<h2>' . text('feed_empty_heading', 'No articles are here... yet.') . '</h2>';
    $showPrivacy = !empty($site_settingss['feed_show_privacy_icon']) && $site_settingss['feed_show_privacy_icon'] == 1;
@endphp

<div id="feed-post-preview"
     style="{{ $feedWrapperStyle }}"
     class="{{ $feedWrapperClass }}"
     hx-swap-oob="true">
     <div class="row">
        <div class="col-md-3">
                <div id="sidebar-wrapper">
                    @include('home.partials.sidebar-light', [
                        'notebooks'     => $notebooks ?? collect()
                    ])
                </div>                        
        </div> 
        @if(isset($article))
            <div id="article-preview" class="col-md-9" hx-trigger="load" hx-get="/htmx/home/recipe-article/{{$article->translation(App::getLocale())->slug}}">
            </div>
        @endif
    </div>
</div>

@if(!empty($site_settingss['feed_custom_css']))
    <style>{!! $site_settingss['feed_custom_css'] !!}</style>
@endif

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
