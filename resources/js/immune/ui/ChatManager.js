import { Immune } from '../Core';
import { Logger } from '@immune/debug/Logger';
import { parse } from 'marked';

/**
 * Chat Manager
 * Handles the chat UI interactions and binds them to the Immune Neural Link.
 */
export class ChatManager {
    constructor() {
        this.dom = {
            input: null,
            sendBtn: null,
            chatList: null,
            scrollContainer: null,
            convId: null,
            reqId: null,
        };

        this.state = {
            isStreaming: false,
            currentReqId: null,
            buffer: '',
        };

        this._bindEvents = this._bindEvents.bind(this);
        this._onSend = this._onSend.bind(this);
        this._onResponseChunk = this._onResponseChunk.bind(this);
        this._onResponseEnd = this._onResponseEnd.bind(this);
        this._onAudio = this._onAudio.bind(this);
    }

    init(selectors = {}) {
        this.dom.input = document.querySelector(selectors.input || '#user_query');
        this.dom.sendBtn = document.querySelector(selectors.sendBtn || '#sndCht');
        this.dom.chatList = document.querySelector(selectors.chatList || '#chat-list');
        this.dom.scrollContainer = document.querySelector(selectors.scrollContainer || '#snippetContent');
        this.dom.convId = document.querySelector(selectors.convId || '#conversation_id');
        this.dom.reqId = document.querySelector(selectors.reqId || '#req_id');

        if (!this.dom.input || !this.dom.sendBtn) {
            Logger.error('ChatManager: Required DOM elements not found.');
            return;
        }

        this._bindEvents();
        this._bindSidebarEvents();
        this._loadWorkflows(); // Load workflows on init
        Logger.ui('ChatManager initialized.');
    }

    _bindEvents() {
        // UI Events
        this.dom.sendBtn.addEventListener('click', this._onSend);
        this.dom.input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') this._onSend(e);
        });

        // Bus Events
        Immune.bus.on('net:responseReady', this._onResponseChunk);
        Immune.bus.on('net:responseEnd', this._onResponseEnd);
        Immune.bus.on('net:error', this._onError.bind(this));
        Immune.bus.on('net:audio', this._onAudio);
    }

    _bindSidebarEvents() {
        const toggleBtn = document.getElementById('mobileChatToggle');
        const closeBtn = document.getElementById('closeSidebarBtn');
        const sidebar = document.getElementById('chatSidebar');
        const overlay = document.getElementById('chatOverlay');

        // Debug check
        if (!toggleBtn) console.warn('ChatManager: #mobileChatToggle not found');
        if (!sidebar) console.warn('ChatManager: #chatSidebar not found');

        const isDesktop = () => window.innerWidth >= 769;

        const openSidebar = () => {
            if (sidebar) {
                if (isDesktop()) {
                    sidebar.classList.remove('collapsed');
                } else {
                    sidebar.classList.add('show');
                }
            }
            if (overlay && !isDesktop()) overlay.classList.add('show');
            if (toggleBtn) toggleBtn.style.display = 'none';
        };

        const closeSidebar = () => {
            if (sidebar) {
                if (isDesktop()) {
                    sidebar.classList.add('collapsed');
                } else {
                    sidebar.classList.remove('show');
                }
            }
            if (overlay) overlay.classList.remove('show');
            if (toggleBtn) toggleBtn.style.display = 'flex';
        };

        const toggleSidebar = () => {
            if (!sidebar) return;
            const open = isDesktop() ? !sidebar.classList.contains('collapsed') : sidebar.classList.contains('show');
            if (open) closeSidebar();
            else openSidebar();
        };

        if (toggleBtn) toggleBtn.addEventListener('click', toggleSidebar);
        if (closeBtn) closeBtn.addEventListener('click', closeSidebar);
        if (overlay) overlay.addEventListener('click', closeSidebar);
    }

    async _loadWorkflows() {
        try {
            const response = await fetch('/api/chat/workflows');
            const data = await response.json();

            const selector = document.getElementById('chat-workflow-selector');
            if (!selector) return;

            if (data.workflows && data.workflows.length > 0) {
                // Separate quick models from custom workflows
                const quickModels = data.workflows.filter(w =>
                    w.name.includes('Chat') && !w.name.includes('Assistant')
                );
                const customWorkflows = data.workflows.filter(w =>
                    !quickModels.includes(w)
                );

                let html = '';
                if (quickModels.length > 0) {
                    html += '<optgroup label="⚡ Quick Models">';
                    quickModels.forEach(w => {
                        html += `<option value="${w.id}">${w.name}</option>`;
                    });
                    html += '</optgroup>';
                }

                if (customWorkflows.length > 0) {
                    html += '<optgroup label="🤖 Custom Workflows">';
                    customWorkflows.forEach(w => {
                        html += `<option value="${w.id}">${w.name}</option>`;
                    });
                    html += '</optgroup>';
                }

                selector.innerHTML = html;
            } else {
                selector.innerHTML = '<option value="">No workflows available</option>';
            }
        } catch (error) {
            Logger.error('Failed to load workflows:', error);
            const selector = document.getElementById('chat-workflow-selector');
            if (selector) {
                selector.innerHTML = '<option value="">Error loading workflows</option>';
            }
        }
    }

    _onSend(e) {
        if (e) e.preventDefault();
        const query = this.dom.input.value.trim();
        if (!query) return;

        this.dom.input.value = '';
        this._appendUserMessage(query);

        // Handle /help command locally
        if (query === '/help') {
            this._showHelp();
            return;
        }

        // Send to Net
        const conversationId = this.dom.convId ? this.dom.convId.value : 'new';
        // Always generate a new ID for a new message
        const reqId = crypto.randomUUID();

        // Prepare UI for response
        this.state.currentReqId = reqId;
        this.state.currentResponseId = reqId;
        this.state.buffer = '';
        this._appendThinkingBlock(reqId);

        let eventType = 'user_message';
        const selectedWorkflow = document.getElementById('chat-workflow-selector')?.value;

        if (selectedWorkflow) {
            eventType = 'workflow_chat_request';
        }

        let payload = {
            user_query: query,
            conversation_id: conversationId,
            req_id: reqId,
            user_id: window.AUTH_USER_ID || '1',
            api_token: window.AUTH_TOKEN || '',
            workflow_id: selectedWorkflow
        };

        // Slash Command Routing (overrides workflow)
        if (query.startsWith('/tts ')) {
            eventType = 'tts_request';
            payload.user_query = query.replace('/tts ', '');
        } else if (query.startsWith('/task ')) {
            eventType = 'task_request';
            payload.user_query = query.replace('/task ', '');
        }

        Immune.net.send({
            event: eventType,
            data: payload
        });
    }

    _showHelp() {
        const helpText = `
**Available Commands:**

| Command | Description |
|---------|-------------|
| \`/help\` | Show this help message |
| \`/tts <text>\` | Convert text to speech |
| \`/task <description>\` | Create a new task |

Type your message normally to chat with the AI.
        `.trim();

        const li = document.createElement('li');
        li.className = 'assistant-msg';
        li.innerHTML = `
            <div class="chat-bubble assistant">
                ${parse(helpText)}
                <div class="timestamp">${new Date().toLocaleTimeString()}</div>
            </div>
        `;
        this.dom.chatList.appendChild(li);
        this._scrollToBottom();
    }

    _onError(data) {
        const errorMsg = data.data?.error || "Unknown error occurred";
        const li = document.createElement('li');
        li.className = 'assistant-msg error';
        li.innerHTML = `
            <div class="chat-bubble assistant error" style="border-left: 3px solid #dc2626; background: #fee2e2; color: #b91c1c;">
                <strong>Error:</strong> ${errorMsg}
                <div class="timestamp">${new Date().toLocaleTimeString()}</div>
            </div>
        `;
        this.dom.chatList.appendChild(li);
        this._scrollToBottom();
    }

    _onResponseChunk(data) {
        // data = { response, conversation_id, response_id, ... }
        if (!data.response) return;

        // Check if we need to switch bubble
        const chunkResponseId = data.response_id || this.state.currentReqId;

        if (chunkResponseId !== this.state.currentResponseId) {
            // New message starting
            this.state.currentResponseId = chunkResponseId;
            this.state.buffer = ''; // Reset buffer for new bubble

            // Check if bubble already exists (e.g. out of order)
            if (!document.getElementById(`resp-content-${chunkResponseId}`)) {
                this._appendThinkingBlock(chunkResponseId);
            }
        }

        // Append to buffer
        this.state.buffer += data.response;

        const block = document.getElementById(`resp-content-${this.state.currentResponseId}`);
        if (block) {
            block.innerHTML = parse(this.state.buffer);
            this._scrollToBottom();
        }
    }

    _onResponseEnd(data) {
        // Finalize
        Logger.ui('Chat Stream Finished');
    }

    _onAudio(data) {
        if (data && data.audio_base64) {
            Logger.ui('Playing Audio...');
            try {
                const snd = new Audio("data:audio/wav;base64," + data.audio_base64);
                snd.play();
            } catch (e) {
                Logger.error("Error playing audio", e);
            }
        }
    }

    _appendUserMessage(text) {
        // Hide empty state if present
        const emptyState = this.dom.chatList.querySelector('.chat-empty');
        if (emptyState) {
            emptyState.style.display = 'none';
        }

        const li = document.createElement('li');
        li.className = 'user-msg';
        li.innerHTML = `
            <div class="chat-bubble user">
                ${text}
                <div class="timestamp">${new Date().toLocaleTimeString()}</div>
            </div>
        `;
        this.dom.chatList.appendChild(li);
        this._scrollToBottom();
    }

    _appendThinkingBlock(reqId) {
        const li = document.createElement('li');
        li.className = 'assistant-msg';
        li.innerHTML = `
            <div class="chat-bubble assistant">
                <div id="resp-content-${reqId}">
                    <div class="typing-indicator">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
                <div class="timestamp">${new Date().toLocaleTimeString()}</div>
            </div>
        `;
        this.dom.chatList.appendChild(li);
        this._scrollToBottom();
    }

    _scrollToBottom() {
        if (this.dom.scrollContainer) {
            this.dom.scrollContainer.scrollTop = this.dom.scrollContainer.scrollHeight;
        }
    }
}

export const Chat = new ChatManager();


