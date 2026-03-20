@php
    $languages = \App\Domains\Publishing\Models\Language::where('active', true)->get();
    $currentLang = app()->getLocale();
    $articleId = isset($article) ? $article->id : null;

    if(isset($article)){ 
        $translations = [
            'title' => $article->translations->pluck('title', 'lang')->toArray(),
            'description' => $article->translations->pluck('description', 'lang')->toArray(),
            'body' => $article->translations->pluck('body', 'lang')->toArray(),
        ];
    } else {
        $translations=[];
    }
@endphp

<div class="post-page" @if($articleId) data-article-id="{{ $articleId }}" @endif>
    <form id="editor-form" @if(isset($article)) hx-post="/htmx/editor/edit/{{ $article->translation(App::getLocale())->slug }}" @else hx-post="/htmx/editor/create" hx-indicator="#spinner" @endif>
        @csrf
        <div class="banner">
            <div class="container" style="padding-right:0;">
                <div class="easy_form_layout">
                    <!-- Left Sidebar Toggle (Mobile) -->
                    <button id="sidebar-toggle-btn" type="button" class="sidebar-toggle">
                        <i class="bi bi-list"></i>
                    </button>
                    <div class="easy-editor-sidebar left-sidebar" id="sidebar">
                        <input type="hidden" id="conversation_id" value="{{ $conv_id ?? '' }}">
                        <div class="mb-3 mt-1">
                            <input type="text" id="sidebar-search" class="form-control" placeholder="{{ text('search_placeholder') }}">
                        </div>
                        <div class="sidebar-h">
                            <div id="sidebar-wrapper">
                            @include('editor.sidebar', [
                                'notebooks' => $notebooks ?? collect(),
                                'orphanArticles' => $orphanArticles ?? collect()
                            ])
                            </div>
                        </div>
                    </div>
                    
                    <!-- Right Sidebar (Visual Tools) -->
                    <div class="easy-editor-sidebar right-sidebar collapsed" id="right_sidebar">
                        <div id="aw-editor-tools" class="px-3"></div>
                    </div>

                    <!-- Main Content -->
                    <div class="easy-editor-content" id="edit_div">
                        <div id="editor-form-message" @if (isset($oob_swap) && $oob_swap) hx-swap-oob="true" @endif>
                            @include('components.form-success-message')
                        </div>
                        
                        <!-- Navigation Tabs -->
                        <div class="tab p-4">
                            <button class="tab-btn tablinks" onclick="openTab(event, 'ckeditor_tab')">{{ text('editor_tab_title') }}</button>
                            <button class="tab-btn tablinks" onclick="openTab(event, 'visual_tab')">{{ text('editor_visual_tab_title') }}</button>
                            
                            <button class="tab-btn" type="button" onclick="toggleLeftSidebar()" title="Toggle App Sidebar" style="margin-left:8px; border:1px solid #e2e8f0;">⬅️</button>
                            <button class="tab-btn" type="button" id="visual-toggle-btn" onclick="window.ImmuneVisualEditor && window.ImmuneVisualEditor.toggleSidebar()" title="Toggle Visual Tools" style="display:none; border:1px solid #e2e8f0;">🛠️</button>
                            @if(isset($article))
                                <div class="f-right">
                                    <a class="scroll-top"  hx-push-url="/editor/{{ $article->translation(App::getLocale())->slug }}"
                                    href="/editor/{{ $article->translation(App::getLocale())->slug }}" hx-target="#app-body">{{ text('editor_code_view_btn') }}</a>
                                    <a class="scroll-top" hx-push-url="/articles/{{ $article->translation(App::getLocale())->slug }}"
                                    hx-get="/htmx/articles/{{ $article->translation(App::getLocale())->slug }}" hx-target="#app-body">{{ text('editor_public_view_btn') }}</a>
                                </div>
                            @else
                                <div class="f-right">
                                    <a class="scroll-top"  hx-push-url="/editor/"
                                    href="/editor/" hx-target="#app-body">{{ text('editor_code_view_btn') }}</a>
                                </div>
                             @endif
                        </div>
                        
                        <div class="m-4">
                            <div class="feed-toggle">
                                <ul id="feed-navigation" style="margin-bottom:0.3rem;"
                                    class="nav nav-pills outline-active">
                                </ul>
                            </div>
                        </div>

                        <!-- Tab Contents -->
                        @include('editor.partials.tabs.ckeditor')
                        @include('editor.partials.tabs.gallery')
                        @include('editor.partials.tabs.visual')

                    </div>
                </div>
            </div>
        </div>
        <button onclick="togglePopup(event)" role="button" type="button" class="btn" id="close">🤖 {{ text('editor_ai_toggle_btn') }}</button>
    </form>
   
   @include('editor.partials.chat-popup')

    <!-- Scripts -->
    <script>
        window.currentLang = "{{ $currentLang }}";
        window.translations = @json($translations);
        window.ckeditorUrl = "{{ asset('external_js/ckeditor.js') }}";
    </script>
    @vite(['resources/js/editor/easy-form.js'])
</div>