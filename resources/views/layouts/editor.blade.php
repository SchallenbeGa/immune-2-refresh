<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $page_title ?? text('page_title_builder') }}</title>

    <link id="theme-css" rel="stylesheet" href="{{ Vite::asset('resources/css/themes/v0/theme-v0.css') }}">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <!-- jQuery (Required for Bootstrap 4 / Tabs / Modals used in Editor) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- HTMX -->
    <script src="https://unpkg.com/htmx.org@1.9.10"></script>
    <script src="https://unpkg.com/htmx.org@1.9.10/dist/ext/head-support.js"></script>
    <script>
        htmx.config.headers = {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
        };
    </script>

    @vite(['resources/css/builder.css', 'resources/js/app.js', 'resources/js/inline-toolbar.js'])
    @stack('styles')

    <style>
        /* Layout Fixes */
        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        #app-body {
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .builder-container {
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        /* Main navbar - ensure it stays at top */
        .builder-container>nav,
        .builder-container>.navbar {
            flex-shrink: 0;
            z-index: 1000;
            position: relative;
        }

        .builder-topbar-area {
            height: 60px;
            flex-shrink: 0;
            border-bottom: 1px solid #dee2e6;
            background: #fff;
            z-index: 100;
            position: relative;
        }

        .builder-body-area {
            flex: 1;
            display: flex;
            overflow: hidden;
            position: relative;
            min-height: 0;
            /* Important for flex children to scroll */
        }

        .builder-sidebar-left {
            width: 280px;
            flex-shrink: 0;
            background: #fff;
            border-right: 1px solid #dee2e6;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .builder-sidebar-left.collapsed {
            margin-left: -280px;
        }

        .builder-sidebar-right {
            width: 300px;
            flex-shrink: 0;
            background: #fff;
            border-left: 1px solid #dee2e6;
            overflow-y: auto;
            transition: margin-right 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .builder-sidebar-right.collapsed {
            margin-right: -300px;
        }

        .builder-canvas-wrapper {
            flex: 1;
            background: #f8f9fa;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            min-width: 0;
            /* Important for flex to work in nested containers */
        }

        .builder-canvas-scroller {
            flex: 1;
            overflow: auto;
            position: relative;
        }

        #builder-canvas {
            min-height: 100%;
            min-width: 100%;
        }
    </style>
</head>

<body hx-ext="head-support">
    <div id="app-body">
        <div class="builder-container">
            <!-- MAIN NAVBAR -->
            <x-public.navbar containerClass="container-fluid" />

            <!-- EDITOR TOPBAR -->
            <div class="builder-topbar-area">
                <div class="h-100 px-3 d-flex align-items-center justify-content-between">
                    @yield('topbar')
                </div>
            </div>

            <!-- BODY -->
            <div class="builder-body-area">
                <!-- LEFT SIDEBAR -->
                <div class="builder-sidebar-left" id="left_sidebar">
                    @yield('left-sidebar')
                </div>

                <!-- CANVAS AREA -->
                <div class="builder-canvas-wrapper">
                    <div class="builder-canvas-scroller" id="main-scroll-area">
                        <!-- Loader -->
                        <div id="canvas-loader" class="d-none">
                            <div class="spinner-border text-primary" role="status"></div>
                        </div>
                        <!-- Content Render -->
                        <div class="d-inline-block text-left shadow-sm bg-white"
                            style="min-height: 800px; min-width: 100%; transition: width 0.3s;" id="builder-canvas">
                            @yield('canvas')
                        </div>
                    </div>
                </div>

                <!-- RIGHT SIDEBAR -->
                <div id="right_sidebar" class="builder-sidebar-right">
                    @yield('right-sidebar')
                </div>
            </div>
        </div>
    </div>

    @yield('modals')

    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.15.0/Sortable.min.js"></script>
    @stack('scripts')

    <script>
        function setResponsive(btn, mode) {
            btn.parentElement.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const canvas = document.getElementById('builder-canvas');
            if (mode === 'mobile') canvas.style.width = '375px';
            else if (mode === 'tablet') canvas.style.width = '768px';
            else canvas.style.width = '100%';
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('right_sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
            }
        }

        function toggleLeftSidebar() {
            const sidebar = document.getElementById('left_sidebar');
            if (sidebar) {
                sidebar.classList.toggle('collapsed');
            }
        }

        // Color scheme toggle (matching app.blade.php implementation)
        (function () {
            let colorScheme = localStorage.getItem('colorScheme') || 'light';

            function applyTheme() {
                document.documentElement.setAttribute('data-theme', colorScheme);
            }

            function switchColorScheme() {
                colorScheme = colorScheme === 'light' ? 'dark' : 'light';
                localStorage.setItem('colorScheme', colorScheme);
                applyTheme();
            }

            // Apply on load
            applyTheme();

            // Expose globally
            window.switchColorScheme = switchColorScheme;
        })();
    </script>

    <!-- Dark Mode Styles (activated via data-theme="dark" on html element) -->
    <style>
        [data-theme="dark"] {
            --bg-primary: #1a1a2e;
            --bg-secondary: #16213e;
            --bg-tertiary: #0f3460;
            --text-primary: #e4e6eb;
            --text-secondary: #b0b3b8;
            --border-color: #3a3b3c;
        }

        [data-theme="dark"] body {
            background-color: var(--bg-primary) !important;
            color: var(--text-primary) !important;
        }

        [data-theme="dark"] .builder-container,
        [data-theme="dark"] .card,
        [data-theme="dark"] .builder-topbar-area,
        [data-theme="dark"] .builder-sidebar-left,
        [data-theme="dark"] .builder-sidebar-right,
        [data-theme="dark"] .nav-tabs,
        [data-theme="dark"] .tab-pane,
        [data-theme="dark"] .form-control,
        [data-theme="dark"] .bg-white {
            background: linear-gradient(90deg, var(--color-navbar), var(--color-bg2-chat)) !important;
            color: var(--text-primary) !important;
            border-color: var(--border-color) !important;
        }

        [data-theme="dark"] .builder-canvas-wrapper {
            background-color: #0d1117 !important;
            background-image: radial-gradient(#3a3b3c 1px, transparent 1px) !important;
        }

        [data-theme="dark"] .text-muted {
            color: var(--text-secondary) !important;
        }

        [data-theme="dark"] .navbar {
            background-color: linear-gradient(90deg, var(--color-navbar), var(--color-bg2-chat)) !important;
            border-color: var(--border-color) !important;
        }

        [data-theme="dark"] .node-item,
        [data-theme="dark"] .workflow-sidebar {
            background: linear-gradient(90deg, var(--color-navbar), var(--color-bg2-chat))
        }

        [data-theme="dark"] .node-item {
            border-color: var(--border-color) !important;
        }

        [data-theme="dark"] .btn-outline-primary,
        [data-theme="dark"] .btn-outline-secondary {
            color: var(--text-primary) !important;
            border-color: var(--border-color) !important;
        }

        [data-theme="dark"] .workflow-sidebar-header {
            background: linear-gradient(90deg, var(--color-navbar), var(--color-bg2-chat)) !important;
        }

        [data-theme="dark"] .node-name {
            color: var(--text-primary) !important;
        }

        [data-theme="dark"] .node-desc,
        [data-theme="dark"] .node-category-label {
            color: var(--text-secondary) !important;
        }
    </style>
</body>

</html>