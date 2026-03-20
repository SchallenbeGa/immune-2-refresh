import { Bus } from '../events/Bus';
import { Logger } from '../debug/Logger';

/**
 * Global Chat Widget
 * A lightweight floating chat panel available on every page.
 * Uses the existing Immune WebSocket connection for real-time messaging.
 */
class GlobalChatWidget {
    constructor() {
        this.isOpen = false;
        this.isMinimized = false;
        this.conversationId = localStorage.getItem('gcw_conversation_id') || null;
        this.currentReqId = null;
        this.buffer = '';

        // DOM references (set in init)
        this.panel = null;
        this.messagesEl = null;
        this.inputEl = null;
        this.badge = null;
    }

    /**
     * Initialize the widget. Called once after DOM is ready.
     */
    init() {
        this.panel = document.getElementById('globalChatPanel');
        if (!this.panel) return; // Not rendered (guest or low role)

        this.messagesEl = this.panel.querySelector('.gcw-messages');
        this.inputEl = this.panel.querySelector('.gcw-input');
        this.badge = document.getElementById('gcwBadge');

        this._bindEvents();
        this._bindBusEvents();

        Logger.ui('GlobalChatWidget initialized');
    }

    /** Toggle panel open/closed */
    toggle() {
        if (this.isOpen) {
            this.close();
        } else {
            this.open();
        }
    }

    /** Open the chat panel */
    open() {
        if (!this.panel) return;
        this.isOpen = true;
        this.isMinimized = false;
        this.panel.classList.add('gcw-open');
        this.panel.classList.remove('gcw-minimized');

        // Focus input
        setTimeout(() => this.inputEl?.focus(), 300);

        // Load or create conversation
        const empty = this.messagesEl?.querySelector('.gcw-empty');
        const hasMessages = this.messagesEl?.querySelector('.user-msg, .assistant-msg');
        if (this.conversationId && (empty || !hasMessages)) {
            this._loadConversation();
        } else if (!this.conversationId) {
            this._createConversation();
        }

        // Hide badge
        if (this.badge) this.badge.style.display = 'none';
    }

    /** Close the panel */
    close() {
        if (!this.panel) return;
        this.isOpen = false;
        this.panel.classList.remove('gcw-open', 'gcw-minimized');
    }

    /** Minimize to just the header bar */
    minimize() {
        if (!this.panel) return;
        this.isMinimized = !this.isMinimized;
        this.panel.classList.toggle('gcw-minimized', this.isMinimized);
    }

    /** Send a message */
    send() {
        const query = this.inputEl?.value?.trim();
        if (!query) return;

        this.inputEl.value = '';
        this._appendUserMessage(query);

        // Generate unique request ID
        const reqId = 'gcw_' + crypto.randomUUID();
        this.currentReqId = reqId;
        this.buffer = '';

        this._appendThinkingBlock(reqId);

        // Send via existing WebSocket
        if (window.Immune?.net) {
            if (window.Immune?.net) {
                window.Immune.net.send({
                    event: 'user_message',
                    data: {
                        user_query: query,
                        conversation_id: this.conversationId || 'new',
                        req_id: reqId,
                        user_id: window.AUTH_USER_ID || '1',
                        api_token: window.AUTH_TOKEN || ''
                    }
                });
            }

            this._scrollToBottom();
        }

    } // End of send()

    // ─── Private Methods ───────────────────────────

    _bindEvents() {
        // Send button
        const sendBtn = this.panel.querySelector('.gcw-send-btn');
        sendBtn?.addEventListener('click', () => this.send());

        // Enter key
        this.inputEl?.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.send();
            }
        });

        // Header buttons
        this.panel.querySelector('.gcw-minimize-btn')?.addEventListener('click', () => this.minimize());
        this.panel.querySelector('.gcw-close-btn')?.addEventListener('click', () => this.close());

        // New conversation button
        this.panel.querySelector('.gcw-new-conv-btn')?.addEventListener('click', () => this._createConversation());
    }

    _bindBusEvents() {
        // Listen for streamed response chunks
        Bus.on('net:responseReady', (data) => {
            if (!this.isOpen) {
                // Show notification badge
                if (this.badge) this.badge.style.display = 'flex';
                return;
            }
            this._onResponseChunk(data);
        });

        Bus.on('net:responseEnd', (data) => {
            Logger.ui('GlobalChatWidget: stream finished');
        });

        Bus.on('net:error', (data) => {
            this._onError(data);
        });
    }

    _onResponseChunk(data) {
        if (!data.response) return;

        const chunkReqId = data.response_id || this.currentReqId;
        if (!chunkReqId) return;

        // Track response_id
        if (chunkReqId !== this.currentReqId) {
            // Possibly a different stream
            if (!chunkReqId.startsWith('gcw_')) return; // Not for us
        }

        this.buffer += data.response;

        const block = document.getElementById(`gcw-resp-${this.currentReqId}`);
        if (block) {
            // Use marked if available, fallback to text
            if (window.marked?.parse) {
                block.innerHTML = window.marked.parse(this.buffer);
            } else {
                block.textContent = this.buffer;
            }
            this._scrollToBottom();
        }

        // Update conversation ID from response
        if (data.conversation_id && this.conversationId !== data.conversation_id) {
            this.conversationId = data.conversation_id;
            localStorage.setItem('gcw_conversation_id', data.conversation_id);
        }
    }

    _onError(data) {
        const thinkingEl = this.messagesEl?.querySelector('.gcw-thinking');
        if (thinkingEl) {
            const errorMsg = data.error || 'Something went wrong';
            thinkingEl.innerHTML = `
                <div class="gcw-error-zone" title="Click to report this error">
                    <div class="gcw-error-text">⚠️ ${this._escapeHtml(errorMsg)}</div>
                    <small class="gcw-error-hint">Tap to report</small>
                </div>`;

            const zone = thinkingEl.querySelector('.gcw-error-zone');
            zone?.addEventListener('click', () => this._reportShakeLog(errorMsg, zone), { once: true });
        }
    }

    async _reportShakeLog(errorMsg, zoneEl) {
        // Immediate visual feedback
        zoneEl.classList.add('gcw-reporting');
        zoneEl.querySelector('.gcw-error-hint').textContent = 'Sending...';

        const context = {
            conversation_id: this.conversationId,
            request_id: this.currentReqId,
            user_agent: navigator.userAgent,
            ws_state: window.Immune?.net?.ws?.readyState ?? 'unknown',
            timestamp: new Date().toISOString(),
            buffer_length: this.buffer?.length || 0,
        };

        try {
            const resp = await fetch('/htmx/shake-log', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                },
                body: new URLSearchParams({
                    error_message: errorMsg,
                    page_url: window.location.href,
                    source: 'chat_widget',
                    context: JSON.stringify(context),
                }),
            });

            if (resp.ok) {
                zoneEl.innerHTML = '<span class="gcw-reported">✅ Reported — thanks!</span>';
                zoneEl.classList.remove('gcw-reporting');
                Logger.ui('ShakeLog: error reported successfully');
            } else {
                zoneEl.querySelector('.gcw-error-hint').textContent = 'Failed — try again';
                zoneEl.classList.remove('gcw-reporting');
            }
        } catch (err) {
            zoneEl.querySelector('.gcw-error-hint').textContent = 'Offline — try later';
            zoneEl.classList.remove('gcw-reporting');
            Logger.error('ShakeLog: failed to report', err);
        }
    }

    async _loadConversation() {
        if (!this.conversationId) return;

        try {
            const resp = await fetch(`/requests/${this.conversationId}/popup-feed`, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            });

            if (resp.ok) {
                const html = await resp.text();
                if (this.messagesEl) {
                    this.messagesEl.innerHTML = html;
                    this._scrollToBottom();
                }
            } else if (resp.status === 404 || resp.status === 403) {
                // Conversation might be deleted or unauthorized, clear it and start over
                localStorage.removeItem('gcw_conversation_id');
                this.conversationId = null;
                this._createConversation();
            }
        } catch (err) {
            Logger.error('Failed to load conversation feed', err);
        }
    }

    async _createConversation() {
        try {
            const resp = await fetch('/chat/popup/new', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'text/html'
                }
            });

            // Get conversation ID from header
            const newConvId = resp.headers.get('X-Conversation-Id');
            if (newConvId) {
                this.conversationId = newConvId;
                localStorage.setItem('gcw_conversation_id', newConvId);
                Logger.ui(`GlobalChatWidget: new conversation ${newConvId}`);
            }

            // Clear messages area
            if (this.messagesEl) {
                this.messagesEl.innerHTML = `
                    <div class="gcw-empty">
                        <p>✨ New conversation started</p>
                        <small>Ask me anything!</small>
                    </div>`;
            }
        } catch (err) {
            Logger.error('Failed to create popup conversation', err);
        }
    }

    _appendUserMessage(text) {
        let container = this.messagesEl?.querySelector('ul');
        if (!container && this.messagesEl) {
            container = document.createElement('ul');
            container.className = 'm-b-0 p-0 d-flex flex-column gap-3';
            container.style.cssText = 'list-style:none;padding-left:0; margin:0; width:100%;';
            this.messagesEl.appendChild(container);
        }

        const li = document.createElement('li');
        li.className = 'user-msg align-self-end text-end mb-1';

        let timestamp = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        li.innerHTML = `<div class="chat-bubble user bg-primary text-white rounded-4 p-2 px-3 d-inline-block shadow-sm" style="max-width: 85%; word-wrap: break-word;">${this._escapeHtml(text)}<div class="timestamp text-white-50 small mt-1 text-end" style="font-size: 0.70rem;">${timestamp}</div></div>`;

        // Remove empty state if present
        const empty = this.messagesEl?.querySelector('.gcw-empty');
        if (empty) empty.remove();

        container?.appendChild(li);
        this._scrollToBottom();
    }

    _appendThinkingBlock(reqId) {
        let container = this.messagesEl?.querySelector('ul');
        if (!container && this.messagesEl) {
            container = document.createElement('ul');
            container.className = 'm-b-0 p-0 d-flex flex-column gap-3';
            container.style.cssText = 'list-style:none;padding-left:0; margin:0; width:100%;';
            this.messagesEl.appendChild(container);
        }

        const li = document.createElement('li');
        li.className = 'assistant-msg align-self-start mb-1 gcw-thinking';
        li.innerHTML = `
            <div class="chat-bubble assistant bg-white text-dark rounded-4 p-2 px-3 shadow-sm border" id="gcw-resp-${reqId}" style="max-width: 85%; word-wrap: break-word;">
                <div class="typing-indicator">
                    <span></span><span></span><span></span>
                </div>
            </div>`;
        container?.appendChild(li);
        this._scrollToBottom();
    }

    _scrollToBottom() {
        if (this.messagesEl) {
            this.messagesEl.scrollTop = this.messagesEl.scrollHeight;
        }
    }

    _escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

export const GCW = new GlobalChatWidget();
