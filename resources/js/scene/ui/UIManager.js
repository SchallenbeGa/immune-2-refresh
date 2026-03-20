
import * as THREE from 'three';
import axios from 'axios';

export class UIManager {
    constructor(game) {
        this.game = game; // Reference to main main class for state access (agents, scene, etc)
        this.activeBubbles = {};
        this.processedLogCount = 0;
    }

    // --- DOM UI ---

    setupDOMListeners() {
        const chatInput = document.getElementById('immersive-chat-input');
        if (chatInput) {
            chatInput.addEventListener('keydown', (e) => {
                e.stopPropagation(); // Prevent game controls
                if (e.key === 'Enter') {
                    if (this.game.handlers.onChatSend) {
                        this.game.handlers.onChatSend(chatInput.value);
                    }
                    chatInput.value = '';
                    this.closeChat();
                }
            });

            // Prevent clicking the input from bubbling up to the container
            ['mousedown', 'click'].forEach(evt => {
                chatInput.addEventListener(evt, (e) => {
                    e.stopPropagation();
                });
            });
        }
    }

    openChat() {
        // OrbitControls doesn't need unlock - controls remain active
        const overlay = document.getElementById('chat-overlay');
        const input = document.getElementById('immersive-chat-input');
        if (overlay && input) {
            overlay.style.display = 'block';
            input.focus();
        }
    }

    closeChat() {
        const overlay = document.getElementById('chat-overlay');
        if (overlay) overlay.style.display = 'none';
        // OrbitControls doesn't need lock - controls remain active
    }

    toggleChat() {
        const overlay = document.getElementById('chat-overlay');
        if (overlay && overlay.style.display === 'block') {
            this.closeChat();
            return false;
        } else {
            this.openChat();
            return true;
        }
    }

    // --- LOGS ---

    loadSceneLogs() {
        const logs = document.getElementById('scene-logs');
        if (!logs) return;

        // Fetch recent scene messages from database
        axios.get('/api/scene/messages')
            .then(response => {
                const messages = response.data.messages || [];
                messages.forEach(msg => {
                    this.renderLogEntry({
                        agentName: msg.agent_name || msg.role || 'system',
                        text: msg.response || msg.user_query,
                        role: msg.role,
                        timestamp: msg.created_at
                    }, logs);
                });
                logs.scrollTop = logs.scrollHeight;
            })
            .catch(err => console.warn('Failed to load scene logs:', err));
    }

    addSceneLog(agentName, text, role = 'assistant') {
        const timestamp = new Date().toISOString();
        const entry = { agentName, text, role, timestamp };

        // Render to UI immediately (database sync happens via workflow)
        const logs = document.getElementById('scene-logs');
        if (logs) {
            this.renderLogEntry(entry, logs);
            logs.scrollTop = logs.scrollHeight;
        }
    }

    renderLogEntry(entry, container) {
        const { agentName, text, timestamp } = entry;
        const line = document.createElement('div');
        line.className = 'scene-log-entry';

        // Color coding
        let color = '#4caf50';
        let displayName = 'System';

        if (agentName === 'user') {
            color = '#2196f3';
            displayName = 'You';
        } else if (agentName) {
            if (agentName.toLowerCase() === 'bear') color = '#795548';
            else if (agentName.toLowerCase() === 'deer') color = '#8bc34a';
            else if (agentName.toLowerCase() === 'raccoon') color = '#9e9e9e';
            displayName = agentName.charAt(0).toUpperCase() + agentName.slice(1);
        }

        // Format time as HH:MM
        const time = new Date(timestamp);
        const timeStr = time.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', hour12: false });

        line.innerHTML = `<span style="color:#666;font-size:0.8em;">[${timeStr}]</span> <span style="color: ${color}; font-weight:bold;">[${displayName}]</span> ${text}`;
        container.appendChild(line);
    }

    clearSceneLogs() {
        localStorage.removeItem('scene_logs');
        const logs = document.getElementById('scene-logs');
        if (logs) logs.innerHTML = '';
    }

    updateWorkflowStatus(status) {
        const statusEl = document.getElementById('scene-workflow-status');
        if (statusEl && status) {
            statusEl.innerText = `Workflow: ${status.toUpperCase()}`;
        }
    }

    renderWorkflowLogs(logs) {
        if (!logs || !Array.isArray(logs)) return;

        // Initialize counter if fresh
        if (typeof this.processedLogCount === 'undefined') this.processedLogCount = 0;

        // If logs array shrank (new run), reset
        if (logs.length < this.processedLogCount) this.processedLogCount = 0;

        const newLogs = logs.slice(this.processedLogCount);
        if (newLogs.length > 0) {
            const logsContainer = document.getElementById('scene-logs');
            if (logsContainer) {
                newLogs.forEach(log => {
                    const line = document.createElement('div');
                    // Format: [DEBUG] Message
                    line.innerHTML = `<span style="color: #aa00ff; font-weight:bold; font-size:0.8em;">[WORKFLOW]</span> <span style="font-size:0.9em; color: #ccc;">${log.message}</span>`;
                    logsContainer.appendChild(line);
                });
                logsContainer.scrollTop = logsContainer.scrollHeight;
            }
            this.processedLogCount = logs.length;
        }
    }

    // --- BUBBLES ---

    updateSpeechBubble(textChunk, responseId, explicitAgentName = null) {
        // Check if we have an active bubble for this responseId
        if (!this.activeBubbles) this.activeBubbles = {};

        let bubble = this.activeBubbles[responseId];

        if (!bubble) {
            // New Bubble - Determine Agent
            let agentName = explicitAgentName;

            // Fallback Heuristic if explicit name is missing
            if (!agentName && responseId && typeof responseId === 'string') {
                if (responseId.includes('deer')) agentName = 'deer';
                else if (responseId.includes('raccoon')) agentName = 'raccoon';
                else if (responseId.includes('bear')) agentName = 'bear';
            }



            // Create new
            bubble = {
                text: '',
                agent: agentName,
                sprite: null,
                lastUpdate: Date.now()
            };
            this.activeBubbles[responseId] = bubble;
        }

        // Update text
        bubble.text += textChunk;

        // Debounce sprite update (don't redraw canvas every character)
        if (Date.now() - bubble.lastUpdate > 100) {
            this.renderBubbleSprite(bubble, responseId);
            bubble.lastUpdate = Date.now();
        }
    }

    renderBubbleSprite(bubble, responseId) {
        // Remove old sprite if exists
        if (bubble.sprite) {
            if (bubble.sprite.parent) bubble.sprite.parent.remove(bubble.sprite);
        }

        if (!bubble.agent) return; // Don't show bubble for unknown agents (System/AI)

        const targetAgent = this.game.agents[bubble.agent];
        if (targetAgent && targetAgent.group) {
            const sprite = this.createAttachedBubble(bubble.text, targetAgent.group);
            bubble.sprite = sprite;
        }
    }

    createAttachedBubble(text, group) {
        const canvas = document.createElement('canvas'); canvas.width = 512; canvas.height = 256;
        const ctx = canvas.getContext('2d');
        // Auto-fix: Darker off-white background to reduce bloom glare
        ctx.fillStyle = 'rgba(230, 230, 230, 0.95)'; ctx.strokeStyle = 'rgba(0,0,0,0.8)'; ctx.lineWidth = 4;
        ctx.beginPath(); ctx.roundRect(10, 10, 492, 236, 30); ctx.fill(); ctx.stroke();

        const fontSize = 32;
        ctx.fillStyle = '#000000'; ctx.font = `bold ${fontSize}px "Inter", sans-serif`; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';

        const maxWidth = 460;
        const words = text.split(' ');
        let lines = [];
        let currentLine = words[0];

        for (let i = 1; i < words.length; i++) {
            const word = words[i];
            const width = ctx.measureText(currentLine + " " + word).width;
            if (width < maxWidth) {
                currentLine += " " + word;
            } else {
                lines.push(currentLine);
                currentLine = word;
            }
        }
        lines.push(currentLine);

        // Center Vertically
        const lineHeight = fontSize * 1.2;
        const totalHeight = lines.length * lineHeight;
        let startY = (256 - totalHeight) / 2 + (fontSize / 2);

        // Draw Lines
        for (let i = 0; i < lines.length; i++) {
            ctx.fillText(lines[i], 256, startY + (i * lineHeight));
        }

        const sprite = new THREE.Sprite(new THREE.SpriteMaterial({ map: new THREE.CanvasTexture(canvas), transparent: true, depthTest: false }));

        // Attach to the group (Local Position)
        sprite.position.set(0, 3.5, 0); // Above the head
        sprite.scale.set(5, 2.5, 1);
        sprite.renderOrder = 999;

        group.add(sprite);
        return sprite;
    }

    /**
     * Shows a temporary bubble for 5 seconds, similar to legacy createSpeechBubble.
     */
    showTemporaryBubble(text, agentName) {
        const responseId = 'temp_' + Date.now();
        this.updateSpeechBubble(text, responseId, agentName);

        // Schedule removal
        setTimeout(() => {
            this.removeBubble(responseId);
        }, 5000);
    }

    removeBubble(responseId) {
        if (this.activeBubbles && this.activeBubbles[responseId]) {
            const bubble = this.activeBubbles[responseId];
            if (bubble.sprite && bubble.sprite.parent) {
                bubble.sprite.parent.remove(bubble.sprite);
            }
            delete this.activeBubbles[responseId];
        }
    }
}
