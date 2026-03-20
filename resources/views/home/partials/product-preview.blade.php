@php
    $feedWrapperClass = $site_settingss['feed_wrapper_class'] ?? '';
    $feedWrapperStyle = $site_settingss['feed_wrapper_style'] ?? 'display:flex;flex-wrap:wrap;';
    $feedCardClass = $site_settingss['feed_card_class'] ?? 'product-preview shadow-sm rounded';
    $feedEmptyHtml = $site_settingss['feed_empty_html'] ?? '<h2>No products available...</h2>';
    $showPrivacy = !empty($site_settingss['feed_show_privacy_icon']) && $site_settingss['feed_show_privacy_icon'] == 1;

    // Optional: show EAV attributes
    $showAttributes = $site_settingss['feed_show_attributes'] ?? true;
@endphp

<div id="feed-product-preview"
     style="{{ $feedWrapperStyle }}"
     class="{{ $feedWrapperClass }}"
     hx-swap-oob="true">

    <div style="width: 100%;"><nav id="feed-pagination"></nav></div>

    @forelse ($products as $product)
        <div id="col-product"
             class="scroll-top"
             hx-push-url="/products/{{ $product->translation(app()->getLocale())->slug }}"
             hx-get="/htmx/products/{{ $product->translation(app()->getLocale())->slug }}"
             hx-target="#app-body">

            <div class="{{ $feedCardClass }}" 
                 style="height:100%;margin: 0.5rem;padding:0.3rem;
                        box-shadow: -1px 1px 1px 1px #999;
                        margin-bottom:1rem;border-radius:5px;">

                {{-- Product Meta Row --}}
                <div class="product-meta">
                    <div class="info">
                        <span>{{ $product->created_at->locale(app()->getLocale())->translatedFormat('F jS, Y') }}</span>
                    </div>

                    @if($showPrivacy)
                        <div style="float:right;">
                            @if($product->is_public)
                                🌍
                            @else
                                🔒
                            @endif
                        </div>
                    @endif

                    {{-- Product Favorite Button --}}
                    @include('home.partials.product-favorite-button', [
                        'product' => $product,
                        'favorite_count' => $product->favoritedUsers->count(),
                        'is_favorited' => auth()->user() ? $product->favoritedByUser(auth()->user()) : false
                    ])
                </div>

                {{-- Product Title --}}
                <h3 style="margin: .3rem 1.5rem 0 .3rem;">
                    {{ $product->translation(app()->getLocale())->title }}
                </h3>

                {{-- Product Short Description --}}
                <p style="word-wrap: break-word;">
                    {{ $product->translation(App::getLocale())->short_description }}
                </p>

                {{-- Optional: Display Price --}}
                <p><strong>{{ money_format('%.2n', $product->price) }}</strong></p>

                {{-- Attributes (EAV) --}}
                @if($showAttributes && isset($product->attributes))
                    <p style="word-wrap: break-word; font-size:0.9rem; opacity:0.8;">
                        @foreach($product->attributes as $attribute)
                            <span><strong>{{ $attribute->name }}:</strong> {{ $attribute->pivot->value }}</span>@if(!$loop->last), @endif
                        @endforeach
                    </p>
                @endif

            </div>
        </div>

    @empty
        {!! $feedEmptyHtml !!}
    @endforelse
</div>

{{-- Custom CSS --}}
@if(!empty($site_settingss['feed_custom_css']))
    <style>{!! $site_settingss['feed_custom_css'] !!}</style>
@endif

{{-- Custom JS Sandbox --}}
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
