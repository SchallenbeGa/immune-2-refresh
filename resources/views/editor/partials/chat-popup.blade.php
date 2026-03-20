<div class="popup-container hidden" id="popupContainer">
    <div class="popup-message" id="popupMessage">
        <div class="popup-layout">
            <div class="popup-sidebar">
                <div class="sidebar-header">
                    <span class="text-muted text-uppercase small"
                        style="font-size: 0.7rem; font-weight: 700; letter-spacing: 0.5px;">History</span>
                    <button class="btn-icon-sm d-inline-block float-end" type="button" title="New Conversation"
                        hx-post="/chat/popup/new" hx-target="#r_history" hx-swap="innerHTML"
                        hx-on::after-request="document.getElementById('text_chat').innerHTML=''; document.getElementById('conversation_id').value=event.detail.xhr.getResponseHeader('X-Conversation-Id') || '';">
                        ➕
                    </button>
                </div>
                <div hx-get="/chat/editor/feed" id="r_history" hx-indicator="#spinner" hx-target="#r_history"
                    hx-trigger="load"></div>
            </div>
            <div class="popup-main">
                <div class="popup-chat-area" id="text_chat"></div>
                <div id="chat_control" class="hidden popup-input-area">
                    <div class="px-2 py-1 border-bottom">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <label class="mb-0 small fw-bold">Workflow:</label>
                        </div>

                        <!-- Unified Workflow Selector -->
                        <select id="chat-workflow-selector" class="form-control form-control-sm">
                            <option value="">Loading workflows...</option>
                        </select>

                        <div class="small text-muted mt-2">💡 Quick models at top</div>
                    </div>
                    <div class="input-wrapper">
                        <input type="text" id="user_query" placeholder="Type your message..." />
                        <button class="btn-send" type="button" id="sndCht">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="22" y1="2" x2="11" y2="13"></line>
                                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>