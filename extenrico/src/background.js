// src/background.js
import { Ollama } from './lib/ollama.js';
import { VectorStore } from './lib/vector_store.js';
import { AuthService } from './lib/auth.js';
import { WebSocketService } from './lib/websocket.js';

console.log('Local AI Reader background process started');

const ollama = new Ollama();
const authService = new AuthService();
const wsService = new WebSocketService(authService);

// Initialize Auth & WS
(async () => {
    await authService.checkAuth();
    if (authService.isAuthenticated) {
        console.log('User authenticated, connecting WS...');
        await wsService.connect();
    } else {
        console.log('User not authenticated');
    }
})();

chrome.runtime.onInstalled.addListener(() => {
    console.log('Extension installed');
    chrome.sidePanel.setPanelBehavior({ openPanelOnActionClick: true });
});

chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
    // --- Auth & System ---
    if (request.action === 'checkAuth') {
        authService.checkAuth().then(isAuthenticated => {
            sendResponse({ isAuthenticated, user: authService.user });
        });
        return true;
    }

    if (request.action === 'login') {
        authService.login();
        sendResponse({ status: 'ok' });
        return true;
    }

    // --- Core Features ---
    if (request.action === 'checkOllama') {
        ollama.getTags()
            .then(data => sendResponse({ status: 'ok', data }))
            .catch(error => sendResponse({ status: 'error', error: error.toString() }));
        return true;
    }

    if (request.action === 'chat') {
        // One-off chat, though streaming is preferred via port
        handleChat(request, sendResponse);
        return true;
    }

    if (request.action === 'saveContent') {
        // Save to Vector Store locally
        const store = new VectorStore();
        store.addDocument(request.url, request.content, request.metadata)
            .then(() => {
                // ALSO save to remote if authenticated
                if (authService.isAuthenticated) {
                    saveToRemote(request);
                }
                sendResponse({ status: 'ok' });
            })
            .catch(e => sendResponse({ status: 'error', error: e.toString() }));
        return true;
    }

    if (request.action === 'search') {
        const store = new VectorStore();
        store.search(request.query)
            .then(results => sendResponse({ results }))
            .catch(e => sendResponse({ status: 'error', error: e.toString() }));
        return true;
    }

    if (request.action === 'listSaved') {
        if (!authService.isAuthenticated) {
            sendResponse({ status: 'error', error: 'Not authenticated' });
            return true;
        }
        fetch(`${authService.baseUrl}/api/extension/saved`, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        })
            .then(r => r.json())
            .then(data => sendResponse({ status: 'ok', data }))
            .catch(e => sendResponse({ status: 'error', error: e.toString() }));
        return true;
    }

    if (request.action === 'deleteSaved') {
        if (!authService.isAuthenticated) {
            sendResponse({ status: 'error', error: 'Not authenticated' });
            return true;
        }
        fetch(`${authService.baseUrl}/api/extension/saved/${request.id}`, {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include'
        })
            .then(r => r.json())
            .then(data => sendResponse({ status: 'ok', data }))
            .catch(e => sendResponse({ status: 'error', error: e.toString() }));
        return true;
    }

    return true; // Keep channel open
});

async function saveToRemote(request) {
    try {
        const response = await fetch(`${authService.baseUrl}/api/extension/save`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify({
                url: request.url,
                title: request.metadata?.title,
                content: request.content,
                metadata: request.metadata
            })
        });
        const data = await response.json();
        console.log('Saved to remote:', data);
    } catch (e) {
        console.error('Failed to save to remote:', e);
    }
}

async function handleChat(request, sendResponse) {
    try {
        // Proxy to local Ollama
        const response = await ollama.chat(request.model, request.messages, null);
        sendResponse({ status: 'ok' });
    } catch (error) {
        console.error('Chat error:', error);
        sendResponse({ status: 'error', error: error.toString() });
    }
}

// Listen for long-lived connections for streaming
chrome.runtime.onConnect.addListener((port) => {
    if (port.name === 'chat_stream') {
        let connected = true;
        port.onDisconnect.addListener(() => { connected = false; });

        port.onMessage.addListener(async (msg) => {
            if (msg.action === 'start_chat') {
                let fullResponse = '';
                try {
                    await ollama.chat(msg.model, msg.messages, (chunk) => {
                        if (connected) port.postMessage(chunk);
                        // Accumulate full response for sync
                        if (chunk?.message?.content) {
                            fullResponse += chunk.message.content;
                        }
                    });
                    if (connected) port.postMessage({ done: true });

                    // Sync to Laravel backend if authenticated
                    if (authService.isAuthenticated && fullResponse) {
                        // Extract the last user message (skip system prompts)
                        const userMessages = (msg.messages || []).filter(m => m.role === 'user');
                        const lastUserMsg = userMessages[userMessages.length - 1]?.content || '';
                        syncChatToRemote(lastUserMsg, fullResponse, msg.conversationId || null);
                    }
                } catch (error) {
                    if (connected) port.postMessage({ error: error.toString() });
                }
            }
        });
    }
});

// Track extension conversation ID for grouping messages
let extensionConversationId = null;

async function syncChatToRemote(userQuery, response, conversationId = null) {
    try {
        const res = await fetch(`${authService.baseUrl}/api/extension/sync-chat`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            credentials: 'include',
            body: JSON.stringify({
                user_query: userQuery,
                response: response,
                conversation_id: conversationId || extensionConversationId
            })
        });
        const data = await res.json();
        if (data.conversation_id) {
            extensionConversationId = data.conversation_id;
        }
        console.log('Chat synced to backend:', data);
    } catch (e) {
        console.error('Failed to sync chat:', e);
    }
}
