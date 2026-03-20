@extends('layouts.app_admin')
@section('content')
    @php
        $user = auth()->user();
        $apiToken = $user ? $user->createToken('SceneChat')->plainTextToken : '';
        $userId = $user ? $user->id : 'guest';
    @endphp
    <meta name="api-token" content="{{ $apiToken }}">
    <meta name="user-id" content="{{ $userId }}">
    <script>
        window.AUTH_USER_ID = "{{ $userId }}";
        window.AUTH_TOKEN = "{{ $apiToken }}";
    </script>
    <script src="https://cdn.jsdelivr.net/npm/marked/marked.min.js"></script>
    <link rel="stylesheet" href="{{ Vite::asset('resources/css/chat.css') }}">

    <div class="container-fluid c_chat p-0">
        <div class="chat-layout">

            {{-- Mobile Toggle --}}
            <button id="mobileChatToggle" class="mobile-chat-toggle" aria-label="Toggle sidebar">
                <i class="bi bi-list"></i>
            </button>
            <div id="chatOverlay" class="chat-overlay"></div>

            {{-- Sidebar --}}
            <div id="chatSidebar" class="chat-sidebar">
                <div class="chat-sidebar-header">
                    <button class="btn-icon-sm" id="closeSidebarBtn" aria-label="Close sidebar">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="chat-sidebar-content">
                    @if (auth()->user()->role > 2)
                        {{-- Actions --}}
                        <div class="px-3 mb-3" style="margin: 0.5rem;">
                            <form action=" {{ route('conversations.store') }}" method="POST">
                                @csrf
                                <button class="chat-action-btn primary" type="submit">
                                    <i class="bi bi-plus-lg"></i> {{ text('chat_new_conversation_btn') }}
                                </button>
                            </form>

                            <form method="post" action="{{ route('chat.messages.clear') }}" class="mt-2">
                                @csrf
                                <button class="chat-action-btn" type="submit">
                                    <i class="bi bi-trash"></i> {{ text('chat_clear_msg_btn') }}
                                </button>
                            </form>

                            <button id="show_code" class="chat-action-btn mt-2" onclick="toggle_code()">
                                <i class="bi bi-code-slash"></i> {{ text('chat_toggle_code_btn') }}
                            </button>
                        </div>

                        <div class="chat-history-divider"></div>

                        {{-- Search Options --}}
                        <div class="chat-search-options">
                            <label class="chat-toggle-label">
                                <input id="web_srch" type="checkbox">
                                <span>🌐 {{ text('chat_web_search_btn') }}</span>
                            </label>
                            <label class="chat-toggle-label">
                                <input id="bcn_srch" type="checkbox">
                                <span>🔎 {{ text('chat_bcn_search_btn') }}</span>
                            </label>
                            <label class="chat-toggle-label">
                                <input id="code_srch" type="checkbox">
                                <span>$ {{ text('chat_code_search_btn') }}</span>
                            </label>
                            <div class="small text-muted mt-2">💡 Type <code>/help</code> for commands</div>
                        </div>

                        <div class="chat-history-divider"></div>

                        {{-- Workflow Selector --}}
                        <div class="px-3 mb-3">
                            <label class="mb-0 small text-uppercase text-muted fw-bold"
                                style="font-size: 11px; letter-spacing: 0.5px;">Workflow</label>
                            <select style="margin:0.5rem;width:100%;" id="chat-workflow-selector"
                                class="form-control form-control-sm mt-2">
                                <option value="">Loading workflows...</option>
                            </select>
                            <div class="small text-muted mt-2">💡 Quick models at top</div>
                        </div>

                        <div class="chat-history-divider"></div>

                        {{-- History List --}}
                        <div class="px-3 mb-2">
                            <small class="text-uppercase text-muted fw-bold"
                                style="font-size: 11px; letter-spacing: 0.5px;">History</small>
                        </div>
                        <div hx-get="/chat/feed" hx-indicator="#spinner" hx-target="#r_history" hx-trigger="load"></div>
                        <div id="r_history" class="chat-history-list"></div>
                    @endif
                </div>
            </div>

            {{-- Main Chat Area --}}
            <div class="chat-main" id="chat_div">
                <input type="hidden" id="req_id" name="req_id" value="{{ $last_req_id ?? 'null' }}">
                <input type="hidden" id="conversation_id" name="conversation_id" value="{{ $conv_id ?? '' }}">

                {{-- Messages --}}
                <div class="chat-messages" id="c_history">
                    <ul class="m-b-0 p-0 flex-column gap-3" id="chat-list" style="list-style:none;padding-left:0;">
                        @forelse($requests as $request)
                            @if($request->sent)
                                {{-- User Message --}}
                                <li class="user-msg align-self-end text-end mb-1">
                                    <div class="chat-bubble user">
                                        {{ $request->user_query }}
                                        <div class="timestamp text-white-50">{{ $request->created_at->format('d/m/Y H:i') }}</div>
                                    </div>
                                </li>

                                {{-- Assistant Response --}}
                                <li class="assistant-msg align-self-start mb-1">
                                    <div class="chat-bubble assistant">
                                        @if ($request->response)
                                            {!! Str::markdown($request->response) !!}
                                        @endif
                                        @if($request->code)
                                            <div class="mt-2 d-flex gap-2">
                                                <button class="btn btn-sm btn-light border"
                                                    onclick="gen_article(event,false,{{ $request->id }})">{{ text('chat_generate_article_btn') }}</button>
                                                <button class="btn btn-sm btn-light border"
                                                    onclick="expand(event,false,{{ $request->id }})">{{ text('chat_show_code_btn') }}</button>
                                            </div>
                                        @endif
                                        <div class="timestamp">{{ $request->updated_at->format('d/m/Y H:i') }}</div>
                                    </div>
                                </li>
                            @else
                                {{-- Pending/Failed Message --}}
                                <li class="user-msg align-self-end text-end mb-1">
                                    <div class="chat-bubble user">
                                        {{ $request->user_query }}
                                        <div class="timestamp text-white-50">{{ $request->created_at->format('d/m/Y H:i') }}</div>
                                    </div>
                                    <button class="btn btn-sm btn-outline-secondary mt-1"
                                        onclick="transmit({{ $request->id }}, '{{ $request->user_query }}')">{{ text('chat_retry_btn') }}</button>
                                </li>
                            @endif
                        @empty
                            <div class="chat-empty">
                                <h2 class="h5 text-muted">No messages yet</h2>
                                <p class="text-muted small">Start a conversation by typing below.</p>
                            </div>
                        @endforelse
                    </ul>
                </div>

                {{-- Token Count --}}
                <div class="ml-1 token-count text-end px-3 py-1 small text-muted" id="char_count">token: 0/2500</div>

                {{-- Input Area --}}
                <form id="chatForm" class="chat-input-area" onsubmit="return false;">
                    <div class="chat-input-wrapper">
                        <input type="text" name="user_query" id="user_query" class="chat-input-field"
                            placeholder="Type a message..." autofocus required>
                        <button id="start-recording" type="button" class="btn-mic" aria-label="Voice input">🎤</button>
                    </div>
                    <button id="sndCht" type="submit" class="btn-send" aria-label="Send message">
                        <i class="bi bi-send-fill" style="font-size: 1.1rem;"></i>
                    </button>
                </form>
            </div>

            {{-- Code Output Panel (Hidden by default or managed by JS) --}}
            <div class="code-output-box d-none" id="responseOutputBox">
                <div class="p-2 border-bottom d-flex justify-content-between align-items-center bg-light">
                    <span class="fw-bold">Generated Code</span>
                    <div>
                        <button class="btn btn-sm btn-secondary" id="copycode" onclick="copy_code()">Copy</button>
                        <button class="btn btn-sm btn-close" onclick="toggle_code()"></button>
                    </div>
                </div>
                <pre id="responseOutput" class="p-3 m-0" style="height: calc(100% - 50px); overflow:auto;"></pre>
            </div>
        </div>
    </div>

    @vite(['resources/js/chat-app.js'])
@endsection