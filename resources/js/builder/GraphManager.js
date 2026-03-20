
import { NodeRenderer } from './NodeRenderer.js';

export class GraphManager {
    constructor(containerId, nodesLayerId, connectionsLayerId) {
        this.container = document.getElementById(containerId);
        this.nodesLayer = document.getElementById(nodesLayerId);
        this.connectionsLayer = document.getElementById(connectionsLayerId);

        this.state = {
            panX: 0,
            panY: 0,
            scale: 1,
            isDraggingCanvas: false,
            nodes: [],
            connections: [],
            selectedNodeId: null,
            selectedConnectionIdx: null,
            nextId: 1
        };

        this.SCALE_MIN = 0.2;
        this.SCALE_MAX = 3;

        // Callback for UI updates (e.g. showing settings)
        this.onNodeSelected = null;
        this.onConnectionSelected = null;
        this.onSelectionCleared = null;

        this.initEvents();
    }

    initEvents() {
        if (!this.container) return;

        // Canvas Pan/Zoom
        let startX, startY;

        this.container.addEventListener('mousedown', (e) => {
            if (e.target === this.container || e.target === this.nodesLayer) {
                this.state.isDraggingCanvas = true;
                startX = e.clientX - this.state.panX;
                startY = e.clientY - this.state.panY;
                this.container.style.cursor = 'grabbing';

                // Deselect on canvas click
                this.clearSelection();
            }
        });

        window.addEventListener('mousemove', (e) => {
            if (this.state.isDraggingCanvas) {
                this.state.panX = e.clientX - startX;
                this.state.panY = e.clientY - startY;
                this.updateTransform();
            }
        });

        window.addEventListener('mouseup', () => {
            this.state.isDraggingCanvas = false;
            if (this.container) this.container.style.cursor = 'grab';
        });

        this.container.addEventListener('wheel', (e) => {
            e.preventDefault();
            const delta = e.deltaY > 0 ? 0.9 : 1.1;
            this.state.scale = Math.min(Math.max(this.state.scale * delta, this.SCALE_MIN), this.SCALE_MAX);
            this.updateTransform();
            this.updateConnections();
        });

        // Drop
        this.container.addEventListener('dragover', (e) => {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'copy';
        });

        this.container.addEventListener('drop', (e) => {
            e.preventDefault();
            const type = e.dataTransfer.getData('type');
            const label = e.dataTransfer.getData('label');

            if (type) {
                const rect = this.container.getBoundingClientRect();
                const x = (e.clientX - rect.left - this.state.panX) / this.state.scale;
                const y = (e.clientY - rect.top - this.state.panY) / this.state.scale;
                this.createNode(type, label, x, y);
            }
        });

        // Key events
        window.addEventListener('keydown', (e) => {
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement.tagName)) return;

            if (e.key === 'Delete' || e.key === 'Backspace') {
                if (this.state.selectedNodeId) {
                    if (confirm('Delete selected node?')) this.deleteNode(this.state.selectedNodeId);
                } else if (this.state.selectedConnectionIdx !== null) {
                    this.deleteConnection(this.state.selectedConnectionIdx);
                }
            }
        });
    }

    updateTransform() {
        const transform = `translate(${this.state.panX}px, ${this.state.panY}px) scale(${this.state.scale})`;
        this.nodesLayer.style.transform = transform;
        this.connectionsLayer.style.transform = transform;
    }

    createNode(type, label, x, y, id = null, data = null) {
        if (!id) {
            id = 'node_' + this.state.nextId++;
        }

        if (!data) {
            data = {};
            const labelLower = label.toLowerCase();
            if (labelLower.includes('ai') || labelLower.includes('gpt') ||
                labelLower.includes('generation') || labelLower.includes('summarizer') ||
                labelLower.includes('writer')) {
                data.model = 'gemma3:latest';
                data.system_prompt = '';
            }
        }

        const nodeData = { id, type, label, x, y, data };
        this.state.nodes.push(nodeData);

        const el = NodeRenderer.render(nodeData);

        // Node Dragging
        el.addEventListener('mousedown', (e) => {
            e.stopPropagation();
            this.selectNode(id);
            this.initNodeDrag(e, id, el);
        });

        // Ports
        const ports = el.querySelectorAll('.node-port');
        ports.forEach(port => {
            port.addEventListener('mousedown', (e) => {
                e.stopPropagation();
                this.startConnectionDrag(id, port, e);
            });
        });

        this.nodesLayer.appendChild(el);
        this.selectNode(id);

        return nodeData;
    }

    initNodeDrag(e, id, el) {
        const startMouseX = e.clientX;
        const startMouseY = e.clientY;
        const startNodeX = parseFloat(el.style.left);
        const startNodeY = parseFloat(el.style.top);

        const onMove = (ev) => {
            const dx = (ev.clientX - startMouseX) / this.state.scale;
            const dy = (ev.clientY - startMouseY) / this.state.scale;

            const newX = startNodeX + dx;
            const newY = startNodeY + dy;

            el.style.left = newX + 'px';
            el.style.top = newY + 'px';

            const node = this.state.nodes.find(n => n.id === id);
            if (node) { node.x = newX; node.y = newY; }

            this.updateConnections();
        };

        const onUp = () => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
        };

        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
    }

    startConnectionDrag(nodeId, portEl, e) {
        if (portEl.classList.contains('input')) return; // Output only for now

        const sourcePort = portEl.dataset.port || '0';

        const getPortCenter = (el) => {
            const rect = el.getBoundingClientRect();
            // ClientX/Y relative to screen.
            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            return {
                x: (centerX - this.container.getBoundingClientRect().left - this.state.panX) / this.state.scale,
                y: (centerY - this.container.getBoundingClientRect().top - this.state.panY) / this.state.scale
            };
        };

        const startPt = getPortCenter(portEl);

        const tempLine = document.createElementNS('http://www.w3.org/2000/svg', 'path');
        tempLine.setAttribute('stroke', '#adb5bd');
        tempLine.setAttribute('stroke-width', '2');
        tempLine.setAttribute('fill', 'none');
        this.connectionsLayer.appendChild(tempLine);

        const onMove = (ev) => {
            const rect = this.container.getBoundingClientRect();
            const currX = (ev.clientX - rect.left - this.state.panX) / this.state.scale;
            const currY = (ev.clientY - rect.top - this.state.panY) / this.state.scale;

            const path = `M ${startPt.x} ${startPt.y} C ${startPt.x + 50} ${startPt.y}, ${currX - 50} ${currY}, ${currX} ${currY}`;
            tempLine.setAttribute('d', path);
        };

        const onUp = (ev) => {
            window.removeEventListener('mousemove', onMove);
            window.removeEventListener('mouseup', onUp);
            tempLine.remove();

            const target = document.elementFromPoint(ev.clientX, ev.clientY);
            if (target && target.classList.contains('node-port') && target.classList.contains('input')) {
                const targetNode = target.closest('.agent-node');
                if (targetNode && targetNode.id !== nodeId) {
                    this.createConnection(nodeId, sourcePort, targetNode.id);
                }
            }
        };

        window.addEventListener('mousemove', onMove);
        window.addEventListener('mouseup', onUp);
    }

    createConnection(sourceId, sourcePort, targetId) {
        this.state.connections.push({ from: sourceId, sourcePort, to: targetId });
        this.updateConnections();
    }

    deleteConnection(idx) {
        this.state.connections.splice(idx, 1);
        this.state.selectedConnectionIdx = null;
        if (this.onSelectionCleared) this.onSelectionCleared();
        this.updateConnections();
    }

    deleteNode(id) {
        this.state.nodes = this.state.nodes.filter(n => n.id !== id);
        this.state.connections = this.state.connections.filter(c => c.from !== id && c.to !== id);

        const el = document.getElementById(id);
        if (el) el.remove();

        if (this.state.selectedNodeId === id) {
            this.state.selectedNodeId = null;
            if (this.onSelectionCleared) this.onSelectionCleared();
        }

        this.updateConnections();
    }

    reRenderNode(id) {
        const nodeData = this.state.nodes.find(n => n.id === id);
        const el = document.getElementById(id);
        if (!nodeData || !el) return;

        const tempEl = NodeRenderer.render(nodeData);
        el.innerHTML = tempEl.innerHTML;

        const ports = el.querySelectorAll('.node-port');
        ports.forEach(port => {
            port.addEventListener('mousedown', (e) => {
                e.stopPropagation();
                this.startConnectionDrag(id, port, e);
            });
        });

        this.updateConnections();
    }

    updateConnections() {
        while (this.connectionsLayer.firstChild) {
            this.connectionsLayer.removeChild(this.connectionsLayer.firstChild);
        }

        this.state.connections.forEach((conn, idx) => {
            const fromNode = document.getElementById(conn.from);
            const toNode = document.getElementById(conn.to);
            if (!fromNode || !toNode) return;

            const fromPorts = fromNode.querySelectorAll('.node-port.output');
            let fromPort = Array.from(fromPorts).find(p => p.dataset.port === String(conn.sourcePort));
            if (!fromPort) fromPort = fromNode.querySelector('.node-port.output');

            const toPort = toNode.querySelector('.node-port.input');
            if (!fromPort || !toPort) return;

            const getPos = (portEl, nodeEl) => {
                const nodeData = this.state.nodes.find(n => n.id === nodeEl.id);
                const portRect = portEl.getBoundingClientRect();
                const nodeRect = nodeEl.getBoundingClientRect();
                const relXScaled = portRect.left - nodeRect.left + portRect.width / 2;
                const relYScaled = portRect.top - nodeRect.top + portRect.height / 2;

                return {
                    x: nodeData.x + (relXScaled / this.state.scale),
                    y: nodeData.y + (relYScaled / this.state.scale)
                };
            };

            const p1 = getPos(fromPort, fromNode);
            const p2 = getPos(toPort, toNode);

            const controlOffset = Math.abs(p2.y - p1.y) / 2 + 50;
            const path = `M ${p1.x} ${p1.y} C ${p1.x} ${p1.y + controlOffset}, ${p2.x} ${p2.y - controlOffset}, ${p2.x} ${p2.y}`;

            const pathEl = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            pathEl.setAttribute('d', path);

            if (this.state.selectedConnectionIdx === idx) {
                pathEl.classList.add('selected');
            }

            pathEl.addEventListener('click', (e) => {
                e.stopPropagation();
                this.selectConnection(idx);
            });

            this.connectionsLayer.appendChild(pathEl);
        });
    }

    selectNode(id) {
        this.state.selectedNodeId = id;
        this.state.selectedConnectionIdx = null;

        document.querySelectorAll('.agent-node').forEach(n => n.classList.remove('selected'));
        const el = document.getElementById(id);
        if (el) el.classList.add('selected');

        this.updateConnections();

        if (this.onNodeSelected) {
            const node = this.state.nodes.find(n => n.id === id);
            this.onNodeSelected(node);
        }
    }

    selectConnection(idx) {
        this.state.selectedNodeId = null;
        this.state.selectedConnectionIdx = idx;

        document.querySelectorAll('.agent-node').forEach(n => n.classList.remove('selected'));
        this.updateConnections();

        if (this.onConnectionSelected) {
            this.onConnectionSelected(this.state.connections[idx], idx);
        }
    }

    clearSelection() {
        this.state.selectedNodeId = null;
        this.state.selectedConnectionIdx = null;
        document.querySelectorAll('.agent-node').forEach(n => n.classList.remove('selected'));
        this.updateConnections();

        if (this.onSelectionCleared) this.onSelectionCleared();
    }

    clearAll() {
        this.state.nodes = [];
        this.state.connections = [];
        while (this.nodesLayer.firstChild) this.nodesLayer.removeChild(this.nodesLayer.firstChild);
        this.updateConnections();
        this.clearSelection();
    }

    loadTemplate(templateData) {
        this.clearAll();

        let maxId = 0;
        templateData.nodes.forEach(n => {
            const num = parseInt(n.id.replace('node_', ''));
            if (num > maxId) maxId = num;
        });
        this.state.nextId = maxId + 1;

        templateData.nodes.forEach(n => {
            // Reconstruct logic, similar to createNode but preserving props
            const x = (typeof n.x === 'number') ? n.x : 100 + (Math.random() * 200);
            const y = (typeof n.y === 'number') ? n.y : 100 + (Math.random() * 200);
            this.createNode(n.type, n.label, x, y, n.id, n.data);
        });

        this.state.connections = structuredClone(templateData.connections || []); // Deep copy
        this.updateConnections();
    }
}
