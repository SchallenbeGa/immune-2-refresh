<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
    @php
        $siteName = \App\Domains\Publishing\Models\SiteSetting::val('site_name', 'Website Builder');
        $siteDesc = \App\Domains\Publishing\Models\SiteSetting::val('site_description', 'Build beautiful websites with zero code.');
        $brandFont = \App\Domains\Publishing\Models\SiteSetting::val('branding_font', 'Inter');
        $brandColor = \App\Domains\Publishing\Models\SiteSetting::val('branding_primary_color', '#667eea');
        $themeBase = \App\Domains\Publishing\Models\SiteSetting::val('theme_base', 'v0');
      @endphp

    <title>{{ $page_title ?? '' }} {{ $siteName }}</title>
    <meta content="{{ $siteDesc }}" name="description">

    {{-- Open Graph / Social --}}
    <meta property="og:title" content="{{ $page_title ?? $siteName }}">
    <meta property="og:description" content="{{ $siteDesc }}">
    <meta property="og:type" content="website">

    {{-- Use dynamic theme --}}
    <link id="theme-css" rel="stylesheet" href="{{ Vite::asset('resources/css/theme-' . $themeBase . '.css') }}">

    {{-- Google Fonts --}}
    <link href="https://fonts.googleapis.com/css2?family={{ urlencode($brandFont) }}:wght@400;600;700&display=swap"
        rel="stylesheet">

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    @vite(['resources/js/app.js'])
    <script src="{{ asset('external_js/htmx.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Log CSRF token presence
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            console.log('CSRF Token in meta:', token ? 'Present' : 'Missing');

            if (typeof htmx !== 'undefined') {
                // Use configRequest event to ensure headers are added dynamically and don't overwrite defaults
                document.body.addEventListener('htmx:configRequest', function (evt) {
                    evt.detail.headers['X-CSRF-TOKEN'] = token;
                    evt.detail.headers['X-Requested-With'] = 'XMLHttpRequest'; // Force AJAX header
                    console.log('HTMX Request Headers:', evt.detail.headers);
                });

                // Also parse any existing body htmx attributes
                htmx.process(document.body);
            } else {
                console.error('HTMX is not loaded!');
            }
        });
    </script>

    <style>
        :root {
            --primary-color:
                {{ $brandColor }}
            ;
            --primary-gradient: linear-gradient(135deg,
                    {{ $brandColor }}
                    0%,
                    {{ $brandColor }}
                    aa 100%);
            --color-primary:
                {{ $brandColor }}
                !important;
        }

        body {
            font-family: '{{ $brandFont }}', sans-serif !important;
            background: #f8f9fa;
        }

        .builder-navbar {
            background: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            padding: 1rem 0;
        }

        .builder-navbar .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .builder-content {
            min-height: calc(100vh - 80px);
        }
    </style>
</head>

<body>
    {{-- Builder Navbar --}}
    <nav class="builder-navbar">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <a class="navbar-brand" href="{{ route('sites.index') }}">
                    🚀 Website Builder
                </a>

                @include('components.builder-navbar')
            </div>
        </div>
    </nav>

    {{-- Main Content --}}
    <div class="builder-content">
        @yield('content')
    </div>

    {{-- Scroll to Top Button --}}
    <button id="scrollUpBtn" class="scroll-top" title="Go to top" style="display: none;">⬆</button>

    <script>
        // Scroll to top functionality
        const scrollUpBtn = document.getElementById('scrollUpBtn');

        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                scrollUpBtn.style.display = 'block';
            } else {
                scrollUpBtn.style.display = 'none';
            }
        });

        scrollUpBtn?.addEventListener('click', () => {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    </script>

    <style>
        .scroll-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--primary-gradient);
            color: white;
            border: none;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .scroll-top:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
        }
    </style>
</body>

</html>