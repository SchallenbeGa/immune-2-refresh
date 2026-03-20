
import { Immune } from '../../immune/Core';
import axios from 'axios';

export class NetworkManager {
    constructor(game) {
        this.game = game;
        this.isPolling = false;
    }

    boot() {
        Immune.boot();
        this.setupBusListeners();
    }

    setupBusListeners() {
        Immune.bus.on('net:responseReady', (data) => {
            // data = { response, conversation_id, response_id, agent_name, ... }

            // Check if this is a message for a known scene agent (broadcast mode)
            const isSceneAgentMessage = data.agent_name &&
                ['bear', 'deer', 'raccoon'].includes(data.agent_name.toLowerCase());

            // Check if response contains agent prefix like [Bear], [Deer], [Raccoon]
            const hasAgentPrefix = data.response &&
                /^\[(Bear|Deer|Raccoon)\]/i.test(data.response);

            // Accept message if:
            // 1. It's from our conversation, OR
            // 2. It's from an active conversation, OR
            // 3. It's a scene agent message (broadcast to scene)
            const shouldAccept = data.response && (
                data.conversation_id == this.game.conversationId ||
                this.game.activeConversations.has(Number(data.conversation_id)) ||
                isSceneAgentMessage ||
                hasAgentPrefix
            );

            if (shouldAccept) {
                console.log('[Scene] Received agent message:', data.agent_name || 'unknown', data.response?.slice(0, 50));
                this.game.ui.updateSpeechBubble(data.response, data.response_id, data.agent_name);
            }
        });

        Immune.bus.on('net:responseEnd', (data) => {
            if (data.conversation_id == this.game.conversationId || this.game.activeConversations.has(Number(data.conversation_id))) {

                if (this.game.ui.activeBubbles) {
                    // Get the tokens collected
                    Object.values(this.game.ui.activeBubbles).forEach(bubble => {
                        // Only log if we haven't logged it yet
                        if (!bubble.logged) {
                            this.game.handleNewMessage({
                                text: bubble.text,
                                role: 'assistant',
                                explicitAgent: bubble.agent
                            });
                            bubble.logged = true; // Prevent duplicate logs

                            // Schedule removal (expiration)
                            setTimeout(() => {
                                this.game.ui.removeBubble(data.req_id + '_' + (data.current_node ? data.current_node.id : ''));
                                // Also remove from UI list if we had logic for that
                                // For now, just remove the sprite
                                if (bubble.sprite && bubble.sprite.parent) {
                                    bubble.sprite.parent.remove(bubble.sprite);
                                }
                                bubble.sprite = null;
                            }, 6000); // 6 seconds after done
                        }
                    });
                }
            }
        });

        // Chat Overlay Listeners
        Immune.bus.on('net:workflow_status', (data) => {
            if (!data) return;

            // Update Status Text
            this.game.ui.updateWorkflowStatus(data.status);

            // Render Logs
            this.game.ui.renderWorkflowLogs(data.logs);

            // Check for Agent Speech in Node Output
            if (data.current_node && data.nodes && data.nodes[data.current_node.id]) {
                const nodeInfo = data.nodes[data.current_node.id];
                if (nodeInfo.status === 'completed' && nodeInfo.output) {
                    const output = nodeInfo.output;
                    // Check standard fields for message content
                    const text = output.message || output.response;

                    if (text && typeof text === 'string') {
                        let agentKey = null;
                        let content = text;

                        // 1. Try Prefix Detection
                        const match = text.match(/^\[(Bear|Deer|Raccoon)\]\s*(.*)/i);
                        if (match) {
                            agentKey = match[1];
                            content = match[2];
                        }
                        // 2. Fallback: Try Node Label Detection
                        else if (nodeInfo.label) {
                            const lbl = nodeInfo.label.toLowerCase();
                            if (lbl.includes('bear')) agentKey = 'Bear';
                            else if (lbl.includes('deer')) agentKey = 'Deer';
                            else if (lbl.includes('raccoon')) agentKey = 'Raccoon';
                        }

                        if (agentKey) {
                            // Normalize Name
                            agentKey = agentKey.charAt(0).toUpperCase() + agentKey.slice(1).toLowerCase();

                            console.log(`[Scene] Workflow Speech for ${agentKey}: ${content}`);

                            // Add to UI Log (Formatted as Chat)
                            this.game.ui.addSceneLog(agentKey, content);

                            this.game.ui.updateSpeechBubble(content, data.req_id + '_' + data.current_node.id, agentKey);

                            // Remove bubble after delay
                            setTimeout(() => {
                                this.game.ui.removeBubble(data.req_id + '_' + data.current_node.id);
                            }, 5000); // 5s display
                        }
                    }
                }
            }
        });
    }

    loadWorldData() {
        return axios.get('/api/scene/agents')
            .then(response => response.data)
            .catch(error => {
                console.error("Failed to load scene world data:", error);
                throw error;
            });
    }

    sendMessage(text, workflowId, conversationId) {
        try {
            // Send via WebSocket to slv.py
            Immune.net.send({
                event: 'workflow_chat_request',
                data: {
                    user_query: text,
                    conversation_id: conversationId,
                    req_id: Date.now().toString(), // Use timestamp as temp ID
                    user_id: window.AUTH_USER_ID || 'guest',
                    api_token: document.querySelector('meta[name="api-token"]')?.content || window.AUTH_TOKEN || '', // Pass token for auth
                    model: 'gpt-4', // Default
                    workflow_id: workflowId // Fallback to Default Chat
                }
            });

            console.log("Sent message to Neural Net via WebSocket");

        } catch (e) {
            console.error(e);
        }
    }
}
