<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    style="--font-size: {{ optional(Auth::user())->preferences['font_size'] ?? '16px' }};">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @props(['page_title' => null, 'navbar_active' => null, 'with_navbar' => true])
    @php
        $siteName = \App\Domains\Publishing\Models\SiteSetting::val('site_name', 'My Website');
        $siteDesc = \App\Domains\Publishing\Models\SiteSetting::val('site_description', 'A wonderful website built with Zero Code.');
        $siteKeys = \App\Domains\Publishing\Models\SiteSetting::val('site_keywords', '');
        $socialImage = \App\Domains\Publishing\Models\SiteSetting::val('social_image', '');

        // Ads
        $site_settings = \App\Domains\Publishing\Models\SiteSetting::allKeyed(); 
      @endphp
    <meta name="description" content="{{ $siteDesc }}">
    <meta name="keywords" content="{{ $siteKeys }}">
    <title>{{ ($page_title ?? '') ? $page_title . ' - ' . $siteName : $siteName }}</title>

    {{-- Open Graph / Social --}}
    <meta property="og:title" content="{{ $page_title ?? $siteName }}">
    <meta property="og:description" content="{{ $siteDesc }}">
    <meta property="og:image" content="{{ $socialImage }}">
    <meta property="og:type" content="website">

    <link id="theme-css" rel="stylesheet" href="{{ Vite::asset('resources/css/themes/v0/theme-v0.css') }}">

    {{-- Context-based CSS loading --}}
    @guest
        <link rel="stylesheet" href="{{ Vite::asset('resources/css/context/guest.css') }}">
    @else
        <link rel="stylesheet" href="{{ Vite::asset('resources/css/context/authenticated.css') }}">
        @if(Auth::user()->role >= 1)
            <link rel="stylesheet" href="{{ Vite::asset('resources/css/context/admin.css') }}">
        @endif
    @endguest

    {{-- Dynamic Fonts --}}
    @php
        $brandFont = \App\Domains\Publishing\Models\SiteSetting::val('branding_font', 'Inter');
        $brandColor = \App\Domains\Publishing\Models\SiteSetting::val('branding_primary_color', '#007bff');
      @endphp
    <link href="https://fonts.googleapis.com/css2?family={{ urlencode($brandFont) }}:wght@400;600;700&display=swap"
        rel="stylesheet">

    {{-- Dynamic Branding --}}
    <style>
        :root {
            --color-primary:
                {{ $brandColor }}
                !important;
            --primary-color:
                {{ $brandColor }}
                !important;
        }

        body {
            font-family: '{{ $brandFont }}', sans-serif !important;
        }

        .btn-primary {
            background-color:
                {{ $brandColor }}
                !important;
            border-color:
                {{ $brandColor }}
                !important;
        }

        .text-primary {
            color:
                {{ $brandColor }}
                !important;
        }
    </style>

    <script src="{{ asset('external_js/htmx.js') }}"></script>
    <script src="{{ asset('external_js/htmx-head-support.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof htmx !== 'undefined') {
                htmx.config.headers = { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content };
            }
        });
    </script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    @if(!empty($site_settings['ads_enabled']) && $site_settings['ads_enabled'] == true)
        @if(($site_settings['ads_provider'] ?? null) === 'google')
            <script async
                src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $site_settings['ads_client_id'] }}"
                crossorigin="anonymous"></script>
        @endif
        {!! $site_settings['ads_custom_script'] ?? '' !!}
    @endif

    {{-- Conditional JavaScript loading --}}
    @guest
        @vite(['resources/js/guest.js'])
    @else
        @vite(['resources/js/app.js'])
    @endguest

    {{-- Inject Auth Data for JS --}}
    <script>
        window.AUTH_USER_ID = {{ Auth::id() ?? 'null' }};
        @auth
            window.AUTH_TOKEN = "{{ Auth::user()->createToken('web_client')->plainTextToken }}";
        @else
            window.AUTH_TOKEN = null;
        @endauth
    </script>
    @stack('styles')
</head>

<body hx-ext="head-support">

    @if($with_navbar)
        <x-public.navbar :navbar_active="$navbar_active" />
    @endif

    <div id="app-body">
        {{ $slot }}
    </div>

    <button id="scrollUpBtn" class="scroll-top" title="Go to top">⬆</button>

    {{-- Global Chat Widget --}}
    @include('components.global-chat-popup')
    <link rel="stylesheet" href="{{ Vite::asset('resources/css/global-chat.css') }}">

    <div id="htmx-redirect"></div>

    <script>
        {!! $site_settings['custom_js'] ?? '' !!}
    </script>

    <script>
            (() => {
                // --- Theme manager ---
                const themeLink = document.getElementById('theme-css');

                const themePaths = {
                    v0: "{{ Vite::asset('resources/css/themes/v0/theme-v0.css') }}",
                    v1: "{{ Vite::asset('resources/css/theme-v1.css') }}",
                    v2: "{{ Vite::asset('resources/css/theme-v2.css') }}"
                };

                let baseTheme = localStorage.getItem('baseTheme') || '{{ optional(Auth::user())->preferences['theme'] ?? 'v0' }}';
                let colorScheme = localStorage.getItem('colorScheme') || '{{ optional(Auth::user())->preferences['color_scheme'] ?? 'light' }}';

                function applyTheme() {
                    themeLink.href = themePaths[baseTheme];
                    document.documentElement.setAttribute('data-theme', colorScheme);
                    // Sync selectors if they exist
                    const selector = document.querySelector('select[onchange^="switchBaseTheme"]');
                    if (selector) selector.value = baseTheme;
                }

                function savePreference(pref) {
                    fetch('/htmx/settings', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify(pref)
                    });
                }

                function switchBaseTheme(newBase) {
                    baseTheme = newBase;
                    localStorage.setItem('baseTheme', newBase);
                    applyTheme();
                    savePreference({ theme: newBase });
                }

                function switchColorScheme() {
                    colorScheme = colorScheme === 'light' ? 'dark' : 'light';
                    localStorage.setItem('colorScheme', colorScheme);
                    applyTheme();
                    savePreference({ color_scheme: colorScheme });
                }

                applyTheme();

                // Expose globally
                window.switchBaseTheme = switchBaseTheme;
                window.switchColorScheme = switchColorScheme;

                // --- Scroll to top ---
                const appBody = document.getElementById('app-body');
                const scrollUpBtn = document.getElementById('scrollUpBtn');

                function scrollToTop() {
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    // Show cheerful message
                    const message = document.createElement('div');
                    // Check if already at top logic (simplified here)
                    if (window.scrollY === 0) {
                        message.textContent = "{{ text('already_on_top', "We're already on top mate") }}";
                        // ... styling ...
                        message.style.cssText = `position: fixed; top: 20px; left: 50%; transform: translateX(-50%); background: var(--primary-color, #5cb85c); color: white; padding: 12px 24px; border-radius: 8px; z-index: 10000; font-weight: 600; animation: slideDown 0.3s ease-out;`;
                        document.body.appendChild(message);
                        setTimeout(() => { message.remove(); }, 2000);
                    }
                }

                if (scrollUpBtn) scrollUpBtn.addEventListener('click', scrollToTop);
                if (appBody) {
                    appBody.addEventListener('click', (e) => {
                        if (e.target.closest('[hx-get].scroll-top')) {
                            e.preventDefault();
                            scrollToTop();
                        }
                    });
                }

                // --- Auto-refresh session ---
                const sessionLifetime = {{ config('session.lifetime') }};
                setTimeout(() => window.location.reload(), sessionLifetime * 60 * 1000);
            })();
    </script>

    @auth
        <x-arcade-scripts />
    @endauth

    @include('layouts.partials.post_transition')
    @stack('scripts')
    <script src="https://cdn.jsdelivr.net/npm/rrweb@latest/dist/record/rrweb-record.min.js"></script>
</body>

</html>