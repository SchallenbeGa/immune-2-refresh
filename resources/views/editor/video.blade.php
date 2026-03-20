<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>Video Editor - {{ $sessionId }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,600&display=swap" rel="stylesheet" />

    <!-- Tailwind CDN for layout -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Scripts & Styles -->
    @vite([
        'resources/css/themes/v0/theme-v0.css',
        'resources/css/video-editor.css',
        'resources/js/app.js',
        'resources/js/video-editor/index.js'
    ])
</head>

<body class="antialiased bg-gray-900 text-white m-0 p-0 overflow-hidden">
    <x-main-navbar-tailwind />

    <div id="app-body" style="height: calc(100vh - 64px); overflow: hidden;">
        <div class="video-editor-container h-full flex flex-col bg-gray-900 text-white overflow-hidden">
            <!-- Header -->
            <header class="h-14 border-b border-gray-700 flex items-center justify-between px-4 bg-gray-800">
                <div class="flex items-center gap-4">
                    <a href="{{ route('home') }}" class="text-gray-400 hover:text-white">
                        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                        </svg>
                    </a>
                    <h1 class="text-sm font-semibold text-white truncate" id="project-title">Loading Project...</h1>
                </div>
                <div class="flex items-center gap-4">
                    <button id="btn-save"
                        class="bg-blue-600 hover:bg-blue-500 px-3 py-1 rounded text-sm text-white transition-colors">Save</button>
                    <button id="btn-export"
                        class="bg-pink-600 hover:bg-pink-500 px-3 py-1 rounded text-sm text-white transition-colors flex items-center gap-2">
                        <span>Export Video</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                        </svg>
                    </button>

                    <!-- View Toggle -->
                    <div class="bg-gray-700 rounded p-1 flex text-xs">
                        <button id="view-preview"
                            class="px-3 py-1 rounded bg-gray-600 text-white font-bold transition-all">Preview</button>
                        <button id="view-storyboard"
                            class="px-3 py-1 rounded text-gray-400 hover:text-white transition-all">Storyboard</button>
                    </div>

                    <!-- Regenerate (Hidden by default) -->
                    <button id="btn-regenerate" class="hidden text-orange-400 hover:text-orange-300 transition-colors"
                        title="Regenerate Video from Article">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                            </path>
                        </svg>
                    </button>
                </div>
            </header>

            <!-- Main Workspace -->
            <main class="flex-1 flex overflow-hidden relative">
                <!-- Sidebar (Assets) -->
                <aside class="w-64 bg-gray-800 border-r border-gray-700 flex flex-col z-20">
                    <!-- Sidebar content -->
                    <div class="p-4 border-b border-gray-700">
                        <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Assets</h3>
                        <div id="assets-list" class="space-y-2 overflow-y-auto max-h-60">
                            <!-- Draggable items -->
                        </div>
                    </div>
                </aside>

                <!-- Loading State -->
                <div id="loader" class="absolute inset-0 bg-gray-900 z-50 flex items-center justify-center">
                    <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-white"></div>
                </div>

                <!-- PREVIEW MODE: Stage -->
                <div id="preview-mode-container" class="flex-1 flex flex-col relative w-full h-full">
                    <div class="flex-1 bg-black flex items-center justify-center p-8 overflow-hidden relative"
                        id="video-canvas-container">
                        <!-- Canvas Stage -->
                        <div id="preview-container" class="relative shadow-2xl bg-black"
                            style="aspect-ratio: 9/16; height: 90%;">
                            <div id="preview-stage" class="w-full h-full relative overflow-hidden">
                                <!-- Elements rendered here -->
                            </div>
                        </div>
                    </div>

                    <!-- Timeline Area -->
                    <div class="h-72 bg-gray-800 border-t border-gray-700 flex flex-col shrink-0 z-30">
                        <!-- Controls -->
                        <!-- Controls -->
                        <div
                            class="h-12 border-b border-gray-700 flex flex-col justify-center px-4 bg-gray-800 gap-1 pb-1">
                            <!-- Seek Bar -->
                            <div class="w-full flex items-center px-1">
                                <input type="range" id="seek-bar" min="0" max="100" value="0" step="0.1"
                                    class="w-full h-1 bg-gray-600 rounded-lg appearance-none cursor-pointer accent-blue-500">
                            </div>

                            <div class="flex items-center justify-between w-full">
                                <div class="flex items-center gap-4">
                                    <!-- Skip Back -->
                                    <button id="btn-skip-back" class="text-gray-400 hover:text-white" title="-5s">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 19l-7-7 7-7m8 14l-7-7 7-7"></path>
                                        </svg>
                                    </button>

                                    <button id="btn-play" class="text-white hover:text-blue-400 transition-colors">
                                        <svg id="icon-play" class="w-6 h-6" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z">
                                            </path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <svg id="icon-pause" class="w-6 h-6 hidden" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                    </button>

                                    <!-- Skip Forward -->
                                    <button id="btn-skip-fwd" class="text-gray-400 hover:text-white" title="+5s">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M13 5l7 7-7 7M5 5l7 7-7 7"></path>
                                        </svg>
                                    </button>

                                    <!-- Go to Start -->
                                    <button id="btn-restart" class="text-gray-500 hover:text-white text-xs ml-2"
                                        title="Go to Start">⏮</button>

                                    <div id="time-display" class="text-xs font-mono text-gray-400 ml-2">00:00 / 00:00
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs text-gray-500">Zoom</span>
                                    <input type="range" min="1" max="50" value="10" class="w-24">
                                </div>
                            </div>
                        </div>

                        <!-- Tracks Container -->
                        <div class="flex-1 overflow-auto relative custom-scrollbar bg-gray-900" id="timeline-container">
                            <div id="timeline-ruler"
                                class="h-6 border-b border-gray-700 relative bg-gray-800 sticky top-0 z-10 w-[2000px]">
                            </div>
                            <div id="timeline-tracks" class="relative w-[2000px] min-h-full pb-10">
                                <!-- Tracks rendered here -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- STORYBOARD MODE: Grid -->
                <div id="storyboard-mode-container" class="hidden flex-1 bg-gray-900 p-8 overflow-y-auto">
                    <div id="storyboard-grid"
                        class="max-w-6xl mx-auto grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Scene Cards render here -->
                    </div>
                </div>

                <!-- Right Sidebar (Properties) -->
                <!-- Shared between modes? Maybe Storyboard has inline editing so this is hidden? -->
                <!-- Let's keep it for global settings or detailed edits if needed, but Storyboard is self-contained. -->
                <aside id="properties-panel" class="w-72 bg-gray-800 border-l border-gray-700 hidden flex-col z-20">
                    <div class="p-4 border-b border-gray-700 font-bold text-sm">Properties</div>
                    <div id="properties-content" class="p-4 space-y-4 overflow-y-auto flex-1">
                        <!-- Properties Form -->
                    </div>
                </aside>
            </main>
        </div>

        <script>
            window.VideoEditorConfig = {
                sessionId: '{{ $sessionId }}',
                routes: {
                    load: '{{ route('video-editor.load', $sessionId) }}',
                    save: '{{ route('video-editor.save', $sessionId) }}',
                    render: '{{ route('video-editor.render', $sessionId) }}',
                    upload: '{{ route('editor.upload') }}',
                    tts_gen: '{{ route('video-editor.tts.gen') }}',
                    tts_status: '{{ route('video-editor.tts.status', ':id') }}',
                    clip_gen: '{{ route('video-editor.clip.gen') }}',
                    clip_status: '{{ route('video-editor.clip.status', ':id') }}'
                },
                csrfToken: '{{ csrf_token() }}'
            };
        </script>
</body>

</html>