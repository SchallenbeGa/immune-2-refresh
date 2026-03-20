
export class SocketHandler {
    constructor(graphManager) {
        this.graphManager = graphManager;
        this.pollingInterval = null;
        this.activeExecutionId = null;
    }

    startPolling(reqId, onStatusUpdate) {
        if (this.pollingInterval) clearInterval(this.pollingInterval);

        const logEl = document.getElementById('execution-live-log');
        if (logEl) {
            logEl.innerHTML = this.formatLogEntry('info', 'Starting workflow execution...');
        }

        this.pollingInterval = setInterval(async () => {
            try {
                const statusUrl = window.AGENT_STATUS_URL.replace('{requestId}', reqId);
                const response = await fetch(statusUrl);
                const data = await response.json();

                this.updateNodeStatuses(data.node_statuses || {}, data.current_node);
                this.updateProgress(data.node_statuses || {}, data.current_node);
                this.updateLiveLog(logEl, data.logs || [], data.status);

                // Animate connections
                this.animateActiveConnections(data.current_node);

                if (data.current_node) {
                    // TODO: Add zoomToNode in GraphManager and expose it
                    // this.graphManager.zoomToNode(data.current_node);
                }

                if (['completed', 'success', 'failed', 'error'].includes(data.status)) {
                    this.stopPolling();
                    if (onStatusUpdate) onStatusUpdate(data.status);
                }
            } catch (e) {
                console.error('Polling error:', e);
            }
        }, 1000);
    }

    stopPolling() {
        if (this.pollingInterval) {
            clearInterval(this.pollingInterval);
            this.pollingInterval = null;
        }
        this.clearConnectionAnimations();
    }

    updateNodeStatuses(nodeStatuses, currentNode) {
        // Clear previous statuses
        document.querySelectorAll('.agent-node').forEach(el => {
            el.classList.remove('status-pending', 'status-running', 'status-success', 'status-error');
            const badge = el.querySelector('.node-status-badge');
            if (badge) badge.remove();
        });

        // Apply new statuses
        for (const [nodeId, rawStatus] of Object.entries(nodeStatuses)) {
            const el = document.getElementById(nodeId);
            if (el) {
                // FIX: Robustly extract status string from various formats
                let status = 'unknown';
                if (typeof rawStatus === 'string') {
                    status = rawStatus;
                } else if (rawStatus && typeof rawStatus === 'object') {
                    // Handle nested status objects
                    status = rawStatus.status || rawStatus.state || 'unknown';
                    if (typeof status === 'object') {
                        status = 'unknown'; // Fallback if still an object
                    }
                }

                // Ensure status is a valid class name (no spaces, special chars)
                status = String(status).replace(/[^a-zA-Z0-9_-]/g, '');
                if (!status) status = 'unknown';

                el.classList.add('status-' + status);

                let badge = el.querySelector('.node-status-badge');
                if (!badge) {
                    badge = document.createElement('div');
                    badge.className = 'node-status-badge';
                    el.appendChild(badge);
                }
                badge.className = 'node-status-badge ' + status;

                if (status === 'success') badge.innerHTML = '<i class="bi bi-check"></i>';
                else if (status === 'error') badge.innerHTML = '<i class="bi bi-x"></i>';
                else if (status === 'running') badge.innerHTML = '<i class="bi bi-arrow-repeat"></i>';
                else badge.innerHTML = '';
            }
        }

        if (currentNode) {
            const currentEl = document.getElementById(currentNode);
            if (currentEl) {
                currentEl.classList.remove('status-pending');
                currentEl.classList.add('status-running');
            }
        }
    }


    updateProgress(nodeStatuses, currentNode) {
        const total = this.graphManager.state.nodes.length;
        let completed = 0;

        for (const rawStatus of Object.values(nodeStatuses)) {
            let status = rawStatus;
            if (typeof rawStatus === 'object' && rawStatus !== null) {
                status = rawStatus.status;
            }

            if (status === 'success' || status === 'error') {
                completed++;
            }
        }

        const progressPct = total > 0 ? Math.round((completed / total) * 100) : 0;

        const countEl = document.getElementById('progress-count');
        if (countEl) countEl.textContent = `${completed}/${total}`;

        const fillEl = document.getElementById('progress-fill');
        if (fillEl) fillEl.style.width = `${progressPct}%`;

        if (currentNode) {
            const node = this.graphManager.state.nodes.find(n => n.id === currentNode);
            const labelEl = document.getElementById('current-node-label');
            if (labelEl && node) labelEl.textContent = node.label;
        }
    }

    animateActiveConnections(currentNodeId) {
        this.clearConnectionAnimations();
        if (!currentNodeId) return;

        // Find connections going INTO the current node
        this.graphManager.state.connections.forEach((conn, idx) => {
            if (conn.to === currentNodeId) {
                const pathEl = this.graphManager.connectionsLayer.querySelector(`path:nth-child(${idx + 1})`);
                // Careful with nth-child, better to use the same logic as creation if possible.
                // GraphManager creates paths in order, so index should match children order 
                // UNLESS GraphManager clears/re-renders. It does re-render all on updateConnections.
                // So index is reliable.
                if (pathEl) {
                    pathEl.classList.add('data-flowing');
                }
            }
        });
    }

    clearConnectionAnimations() {
        if (!this.graphManager.connectionsLayer) return;
        this.graphManager.connectionsLayer.querySelectorAll('path.data-flowing').forEach(p => {
            p.classList.remove('data-flowing');
        });
    }

    formatLogEntry(type, message, nodeId = null) {
        const timestamp = new Date().toLocaleTimeString('en-US', { hour12: false, hour: '2-digit', minute: '2-digit', second: '2-digit' });
        let nodeLink = '';
        if (nodeId) {
            const node = this.graphManager.state.nodes.find(n => n.id === nodeId);
            const label = node ? node.label : nodeId;
            nodeLink = `<span class="log-node-link" onclick="document.getElementById('${nodeId}').scrollIntoView({behavior:'smooth'})">${label}</span>: `;
        }
        return `<div class="log-entry ${type}">
            <span class="log-timestamp">${timestamp}</span>
            <span class="log-message">${nodeLink}${message}</span>
        </div>`;
    }

    updateLiveLog(logEl, logs, status) {
        if (!logEl) return;

        if (!Array.isArray(logs)) {
            if (typeof logs === 'string' && logs) {
                logEl.innerHTML = this.formatLogEntry('info', logs);
            }
        } else if (logs.length > 0) {
            logEl.innerHTML = logs.map(log => {
                const type = log.type || 'info';
                const message = log.message || log;
                const nodeId = log.node_id || null;
                return this.formatLogEntry(type, message, nodeId);
            }).join('');
            logEl.scrollTop = logEl.scrollHeight;

            // Auto expand/show if logs arrive?
        }

        if (status === 'completed' || status === 'success') {
            logEl.innerHTML += this.formatLogEntry('success', '✓ Workflow completed successfully!');
        } else if (status === 'failed' || status === 'error') {
            logEl.innerHTML += this.formatLogEntry('error', '✗ Workflow failed.');
        }
    }
}
