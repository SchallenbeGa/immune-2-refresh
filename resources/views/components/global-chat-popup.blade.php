{{-- Global Chat Widget - Floating AI Popup --}}
{{-- Only rendered for authenticated users with role > 2 --}}
@auth
    @if(auth()->user()->role >= 1)
        <div id="globalChatPanel" class="gcw-panel" role="dialog" aria-label="AI Chat Assistant">
            {{-- Header --}}
            <div class="gcw-header">
                <div class="gcw-header-title">
                    <span class="gcw-status-dot"></span>
                    AI Assistant
                </div>
                <div class="gcw-header-actions">
                    <button class="gcw-new-conv-btn" aria-label="New conversation" title="New conversation">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                    <button class="gcw-minimize-btn" aria-label="Minimize chat">
                        <i class="bi bi-dash-lg"></i>
                    </button>
                    <button class="gcw-close-btn" aria-label="Close chat">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>

            {{-- Body --}}
            <div class="gcw-body">
                <div class="gcw-messages">
                    <div class="gcw-empty">
                        <p>💬 How can I help?</p>
                        <small>Ask me anything.</small>
                    </div>
                </div>
            </div>

            {{-- Footer --}}
            <div class="gcw-footer">
                <input type="text" class="gcw-input" placeholder="Ask something..." aria-label="Chat message">
                <button class="gcw-send-btn" aria-label="Send message">
                    <i class="bi bi-send-fill"></i>
                </button>
            </div>
        </div>
    @endif
@endauth