import { Immune } from '@immune/Core';
import { Engine } from '@immune/canvas/Engine';
import { RectNode, CircleNode } from '@immune/canvas/nodes/ShapeNode';
import { TextNode } from '@immune/canvas/nodes/TextNode';
import { LineNode } from '@immune/canvas/nodes/LineNode';
import { ImageNode } from '@immune/canvas/nodes/ImageNode';

/**
 * Design Block - The Visual Cortex
 * Integrates the Immune Canvas Engine into the Visual Editor.
 */
export class DesignBlock {
    static get type() { return 'design'; }
    static get label() { return 'Canvas'; }
    static get icon() {
        return '<path d="M12 2a10 10 0 1 0 10 10 10.011 10.011 0 0 0-10-10zm0 14a4 4 0 1 1 4-4 4.005 4.005 0 0 1-4 4zm0-6a2 2 0 1 0 2 2 2.002 2.002 0 0 0-2-2z"/>';
    }

    constructor(containerElement, props = {}) {
        this.container = containerElement;
        this.props = props;
        this.readOnly = props.readOnly === true;
        this.engine = null;
        this.canvasId = 'immune-canvas-' + Math.random().toString(36).substr(2, 9);

        // History State
        this.history = [];
        this.historyIndex = -1;
        this.maxHistory = 50;
    }

    mount() {
        // Create Wrapper
        this.wrapper = document.createElement('div');
        this.wrapper.className = 'immune-design-block';
        this.wrapper.style.width = '100%';
        this.wrapper.style.height = this.props.height || '500px';
        this.wrapper.style.border = '1px solid #e2e8f0';
        this.wrapper.style.borderRadius = '8px';
        this.wrapper.style.overflow = 'hidden';
        this.wrapper.style.position = 'relative';
        // this.wrapper.style.backgroundColor = '#f8fafc'; // Start commented out to let CSS handle it
        this.wrapper.style.display = 'flex';
        this.wrapper.style.flexDirection = 'column';

        // Create Canvas Container
        this.canvasDiv = document.createElement('div');
        this.canvasDiv.id = this.canvasId;
        this.canvasDiv.style.width = '100%';
        this.canvasDiv.style.flex = '1'; // Take remaining height
        this.canvasDiv.style.position = 'relative'; // For absolute children like property panel
        this.wrapper.appendChild(this.canvasDiv);

        this.container.innerHTML = '';
        this.container.appendChild(this.wrapper);

        // Boot Immune if needed (should already be booted by ChatApp or Core)
        // Check if Immune is global or imported. We use the imported one.
        if (!window.Immune) {
            Immune.boot();
        }

        // Init Engine
        this.engine = new Engine(this.canvasId);

        // Load Data
        if (this.props.data) {
            this.engine.load(this.props.data);
            // Verify if data is valid JSON or object
            console.log("DesignBlock: Loading data", this.props.data);
        } else {
            // Demo Content
            const rect = new RectNode({ x: 100, y: 100, width: 100, height: 100, fill: '#3b82f6' });
            this.engine.add(rect);
        }

        // Toolbar will be rendered when block is selected in the visual editor
        // via showToolbar() method. For standalone usage, render it on the wrapper.
        if (!this.readOnly && !document.querySelector('.aw-editor-sidebar')) {
            // Standalone mode - render toolbar on wrapper
            this.renderToolbar();
        }

        // Hook into engine events
        // Hook into engine events
        // this.engine.canvas.on('object:modified', () => this.sync());
        // this.engine.canvas.on('object:added', () => this.sync());
        // this.engine.canvas.on('object:removed', () => this.sync());

        // Listen for AI responses
        // Listen for AI responses
        if (window.Echo) {
            // Assuming we use Laravel Echo or a similar mechanism for WS
            // For now, we'll assume Immune.socket or a global event bus
            // If slv.py sends to 'design:layout', the browser needs to receive it.
            // This part might need adjustment based on how the 'Master' relays messages.
        }

        // Listen to local bus for AI results if relayed
        // Immune.bus.on('design:layout', (data) => { ... })

        // Property Panel & Selection Events
        this.renderPropertyPanel();

        if (this.engine.on) {
            this.engine.on('selection:created', (node) => this.updatePropertyPanel(node));
            this.engine.on('selection:updated', (node) => {
                this.updatePropertyPanel(node);
                this.saveState();
            });
            this.engine.on('selection:cleared', () => this.updatePropertyPanel(null));
            this.engine.on('node:modified', (node) => this.updatePropertyPanel(node)); // Live update
        }

        // Initial State
        setTimeout(() => this.saveState(), 100);

        // Keyboard Shortcuts
        this._onKeyDown = this._onKeyDown.bind(this);
        window.addEventListener('keydown', this._onKeyDown);
    }

    renderPropertyPanel() {
        this.propPanel = document.createElement('div');
        this.propPanel.className = 'immune-property-panel';
        this.propPanel.style.display = 'none'; // Hidden by default
        this.wrapper.appendChild(this.propPanel);
    }

    updatePropertyPanel(node) {
        if (!this.propPanel) return;

        if (!node) {
            this.propPanel.style.display = 'none';
            return;
        }

        this.propPanel.style.display = 'flex';
        this.propPanel.innerHTML = '';

        // Title
        const typeTitle = document.createElement('div');
        typeTitle.className = 'immune-prop-title';
        typeTitle.innerText = (node.constructor.type || 'Object').toUpperCase();
        this.propPanel.appendChild(typeTitle);

        // Common Transform Group
        const transformGroup = this.createPropGroup('Transform');

        // X / Y
        const posRow = document.createElement('div');
        posRow.className = 'immune-prop-row';
        posRow.appendChild(this.createInput('X', node.x, 'number', (v) => this.updateNode(node, 'x', parseFloat(v))));
        posRow.appendChild(this.createInput('Y', node.y, 'number', (v) => this.updateNode(node, 'y', parseFloat(v))));
        transformGroup.appendChild(posRow);

        // Rotation
        const rotRow = document.createElement('div');
        rotRow.className = 'immune-prop-row';
        rotRow.appendChild(this.createInput('Rot°', node.rotation || 0, 'number', (v) => this.updateNode(node, 'rotation', parseFloat(v))));
        transformGroup.appendChild(rotRow);

        this.propPanel.appendChild(transformGroup);

        // Specific Properties
        const styleGroup = this.createPropGroup('Properties');

        if (node.w !== undefined) {
            const sizeRow = document.createElement('div');
            sizeRow.className = 'immune-prop-row';
            sizeRow.appendChild(this.createInput('W', node.w, 'number', (v) => this.updateNode(node, 'w', parseFloat(v))));
            sizeRow.appendChild(this.createInput('H', node.h, 'number', (v) => this.updateNode(node, 'h', parseFloat(v))));
            styleGroup.appendChild(sizeRow);
        }

        if (node.radius !== undefined) {
            styleGroup.appendChild(this.createPropRow('Radius', node.radius, 'number', (v) => this.updateNode(node, 'radius', parseFloat(v))));
        }

        if (node.text !== undefined) {
            // Text Area
            const textRow = document.createElement('div');
            textRow.className = 'immune-prop-group';
            const label = document.createElement('div');
            label.className = 'immune-prop-label';
            label.innerText = 'Content';

            const textarea = document.createElement('textarea');
            textarea.className = 'immune-prop-input';
            textarea.value = node.text;
            textarea.rows = 2;
            textarea.oninput = (e) => this.updateNode(node, 'text', e.target.value);

            textRow.appendChild(label);
            textRow.appendChild(textarea);
            styleGroup.appendChild(textRow);

            // Font Size
            styleGroup.appendChild(this.createPropRow('Size', node.fontSize, 'number', (v) => this.updateNode(node, 'fontSize', parseFloat(v))));
        }

        if (node.x2 !== undefined) {
            const endRow = document.createElement('div');
            endRow.className = 'immune-prop-row';
            endRow.appendChild(this.createInput('X2', node.x2, 'number', (v) => this.updateNode(node, 'x2', parseFloat(v))));
            endRow.appendChild(this.createInput('Y2', node.y2, 'number', (v) => this.updateNode(node, 'y2', parseFloat(v))));
            styleGroup.appendChild(endRow);

            styleGroup.appendChild(this.createPropRow('Width', node.lineWidth, 'number', (v) => this.updateNode(node, 'lineWidth', parseFloat(v))));
        }

        if (node.fill !== undefined) {
            styleGroup.appendChild(this.createPropRow('Fill', node.fill, 'color', (v) => this.updateNode(node, 'fill', v)));
        }

        if (node.stroke !== undefined) {
            styleGroup.appendChild(this.createPropRow('Stroke', node.stroke, 'color', (v) => this.updateNode(node, 'stroke', v)));
        }

        this.propPanel.appendChild(styleGroup);
    }

    updateNode(node, key, value) {
        if (node[key] === value) return;
        node[key] = value;

        if (typeof node._updateBounds === 'function') {
            node._updateBounds();
        }

        this.engine.isDirty = true;

        // Debounce save state or save on specific events? 
        // For inputs, we might want to save on 'change' not 'input'. 
        // But for now, let's just save.
        this.saveState();
    }

    // Helper to create grouping
    createPropGroup(title) {
        const group = document.createElement('div');
        group.className = 'immune-prop-group';
        const titleEl = document.createElement('div');
        titleEl.className = 'immune-prop-title';
        titleEl.innerText = title;
        group.appendChild(titleEl);
        return group;
    }

    createPropRow(label, value, type, onChange) {
        const row = document.createElement('div');
        row.className = 'immune-prop-row';
        row.appendChild(this.createInput(label, value, type, onChange));
        return row;
    }

    createInput(labelStr, value, type, onChange) {
        const container = document.createElement('div');
        container.style.display = 'flex';
        container.style.alignItems = 'center';
        container.style.gap = '8px';
        container.style.flex = '1';

        const label = document.createElement('div');
        label.className = 'immune-prop-label';
        label.innerText = labelStr;

        const input = document.createElement('input');
        input.className = 'immune-prop-input';
        input.type = type === 'color' ? 'color' : (type === 'number' ? 'number' : 'text');
        input.value = value;

        input.oninput = (e) => onChange(e.target.value);

        container.appendChild(label);
        container.appendChild(input);
        return container;
    }

    // --- History & State ---

    saveState() {
        if (!this.engine) return;

        const json = JSON.stringify(this.engine.toJSON());

        // If we are in middle of history, cut off future
        if (this.historyIndex < this.history.length - 1) {
            this.history = this.history.slice(0, this.historyIndex + 1);
        }

        // Avoid dupes (simple string comparison)
        if (this.history.length > 0 && this.history[this.history.length - 1] === json) {
            return;
        }

        this.history.push(json);
        this.historyIndex++;

        if (this.history.length > this.maxHistory) {
            this.history.shift();
            this.historyIndex--;
        }

        this.sync();
    }

    undo() {
        if (this.historyIndex > 0) {
            this.historyIndex--;
            const json = JSON.parse(this.history[this.historyIndex]);
            this.engine.load(json);
            this.updatePropertyPanel(null);
            this.sync();
        }
    }

    redo() {
        if (this.historyIndex < this.history.length - 1) {
            this.historyIndex++;
            const json = JSON.parse(this.history[this.historyIndex]);
            this.engine.load(json);
            this.updatePropertyPanel(null);
            this.sync();
        }
    }

    renderToolbar() {
        if (this.readOnly) return;

        // Target the sidebar's toolbar area (where bold/italic/link buttons are)
        const sidebarToolbar = document.querySelector('.aw-editor-toolbar');
        const targetContainer = sidebarToolbar || this.wrapper;

        const toolbar = document.createElement('div');
        toolbar.className = 'immune-canvas-toolbar';
        toolbar.id = 'immune-canvas-toolbar-instance';

        if (sidebarToolbar) {
            toolbar.classList.add('immune-toolbar-sidebar');
            // Hide text formatting buttons (they don't apply to canvas)
            sidebarToolbar.querySelectorAll('[data-format]').forEach(btn => {
                btn.style.display = 'none';
            });
        }

        const tools = [
            {
                type: 'button',
                label: '📂',
                action: (btn) => this.showTemplates(btn),
                title: 'Templates'
            },
            {
                type: 'button',
                label: '✨',
                action: () => this.showGenerateModal(),
                className: 'primary',
                title: 'Generate with AI'
            },
            {
                type: 'button',
                label: '⛶',
                action: () => this.toggleFullScreen(),
                title: 'Full Screen',
                className: 'immune-btn-fs'
            },
            { type: 'divider' },
            {
                type: 'button',
                label: '↩️',
                action: () => this.undo(),
                title: 'Undo'
            },
            {
                type: 'button',
                label: '↪️',
                action: () => this.redo(),
                title: 'Redo'
            },
            { type: 'divider' },
            {
                type: 'button',
                label: '⬜',
                action: () => this.addRect(),
                title: 'Rectangle'
            },
            {
                type: 'button',
                label: '⚪',
                action: () => this.addCircle(),
                title: 'Circle'
            },
            {
                type: 'button',
                label: '╱',
                action: () => this.addLine(),
                title: 'Line'
            },
            {
                type: 'button',
                label: 'T',
                action: () => this.addText(),
                title: 'Text'
            },
            { type: 'divider' },
            {
                type: 'button',
                label: '⬆️',
                action: () => { this.engine.bringToFront(); this.saveState(); },
                title: 'Bring to Front'
            },
            {
                type: 'button',
                label: '⬇️',
                action: () => { this.engine.sendToBack(); this.saveState(); },
                title: 'Send to Back'
            },
            {
                type: 'button',
                label: '🗑️',
                action: () => { this.engine.removeSelected(); this.saveState(); },
                title: 'Delete',
                className: 'text-red-500'
            }
        ];

        tools.forEach(tool => {
            if (tool.type === 'divider') {
                const divider = document.createElement('div');
                divider.className = 'immune-toolbar-divider';
                toolbar.appendChild(divider);
            } else {
                const btn = document.createElement('button');
                btn.innerHTML = tool.label;
                btn.className = `immune-toolbar-btn ${tool.className || ''}`;
                btn.onclick = () => tool.action(btn);
                if (tool.title) btn.title = tool.title;
                toolbar.appendChild(btn);
            }
        });

        if (sidebarToolbar) {
            // Remove any existing canvas toolbar first
            const existing = sidebarToolbar.querySelector('#immune-canvas-toolbar-instance');
            if (existing) existing.remove();

            targetContainer.appendChild(toolbar);
            this.toolbarElement = toolbar;
            this.sidebarToolbar = sidebarToolbar; // Keep ref for cleanup
        } else {
            this.wrapper.insertBefore(toolbar, this.wrapper.firstChild);
        }
    }

    hideToolbar() {
        // Remove canvas toolbar and restore text formatting buttons
        if (this.toolbarElement) {
            this.toolbarElement.remove();
            this.toolbarElement = null;
        }
        if (this.sidebarToolbar) {
            this.sidebarToolbar.querySelectorAll('[data-format]').forEach(btn => {
                btn.style.display = '';
            });
            this.sidebarToolbar = null;
        }
    }

    showToolbar() {
        // Called when the block is selected in the visual editor
        if (!this.readOnly && !this.toolbarElement) {
            this.renderToolbar();
        }
    }

    addRect() {
        const rect = new RectNode({
            x: 100,
            y: 100,
            width: 100,
            height: 100,
            fill: '#ef4444'
        });
        this.engine.add(rect);
        this.saveState();
    }

    addCircle() {
        const circle = new CircleNode({
            x: 250,
            y: 150,
            radius: 50,
            fill: '#3b82f6'
        });
        this.engine.add(circle);
        this.saveState();
    }

    addLine() {
        const line = new LineNode({
            x: 100,
            y: 100,
            x2: 200,
            y2: 200,
            stroke: '#000000',
            lineWidth: 2
        });
        this.engine.add(line);
        this.saveState();
    }

    addText() {
        const text = new TextNode({
            x: 100,
            y: 300,
            text: 'Hello Canvas',
            fontSize: 24
        });
        this.engine.add(text);
        this.saveState();
    }

    async showTemplates(btn) {
        // Simple dropdown logic
        let dropdown = this.wrapper.querySelector('.immune-templates-dropdown');
        if (dropdown) {
            dropdown.remove();
            return;
        }

        dropdown = document.createElement('div');
        dropdown.className = 'immune-templates-dropdown bg-white border border-slate-200 rounded shadow-lg absolute mt-2 w-64 max-h-96 overflow-y-auto';
        dropdown.style.top = '45px';
        dropdown.style.left = '10px';
        dropdown.style.zIndex = '101';

        try {
            const res = await fetch('/api/canvas/templates');
            const templates = await res.json();

            templates.forEach(t => {
                const item = document.createElement('div');
                item.className = 'p-3 hover:bg-slate-50 cursor-pointer border-b border-slate-100 last:border-0';
                item.innerHTML = `
                    <div class="font-medium text-slate-800">${t.name}</div>
                    <div class="text-xs text-slate-500">${t.description}</div>
                `;
                item.onclick = () => {
                    this.engine.load(t.data);
                    dropdown.remove();
                    this.sync();
                };
                dropdown.appendChild(item);
            });
        } catch (e) {
            dropdown.innerHTML = '<div class="p-3 text-red-500 text-sm">Failed to load templates.</div>';
        }

        this.wrapper.appendChild(dropdown);

        // Close on click outside
        const close = (e) => {
            if (!btn.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.remove();
                document.removeEventListener('click', close);
            }
        };
        setTimeout(() => document.addEventListener('click', close), 0);
    }

    showGenerateModal() {
        // Prevent duplicate modals
        if (this.wrapper.querySelector('.immune-modal-overlay')) return;

        // Create overlay
        const overlay = document.createElement('div');
        overlay.className = 'immune-modal-overlay';

        // Create modal content
        const modal = document.createElement('div');
        modal.className = 'immune-modal';

        // Header
        const header = document.createElement('div');
        header.className = 'immune-modal-header';
        header.innerHTML = '<h3 class="immune-modal-title">Generate Diagram</h3>';

        const closeBtn = document.createElement('button');
        closeBtn.className = 'immune-modal-close';
        closeBtn.innerHTML = '&times;';
        closeBtn.onclick = () => overlay.remove();
        header.appendChild(closeBtn);

        // Body
        const body = document.createElement('div');
        body.className = 'immune-modal-body';

        const label = document.createElement('label');
        label.className = 'immune-modal-label';
        label.innerText = 'Prompt';

        const textarea = document.createElement('textarea');
        textarea.className = 'immune-modal-textarea';
        textarea.rows = 4;
        textarea.placeholder = 'Describe the architecture or flow you want to visualize...';

        body.appendChild(label);
        body.appendChild(textarea);

        // Footer
        const footer = document.createElement('div');
        footer.className = 'immune-modal-footer';

        const cancelBtn = document.createElement('button');
        cancelBtn.className = 'immune-btn immune-btn-secondary';
        cancelBtn.innerText = 'Cancel';
        cancelBtn.onclick = () => overlay.remove();

        const generateBtn = document.createElement('button');
        generateBtn.className = 'immune-btn immune-btn-primary';
        generateBtn.innerHTML = '<span>Generate</span>';

        generateBtn.onclick = () => {
            const promptVal = textarea.value.trim();
            if (!promptVal) {
                textarea.focus();
                return;
            }
            this.generateCanvas(promptVal);
            overlay.remove();
        };

        footer.appendChild(cancelBtn);
        footer.appendChild(generateBtn);

        modal.appendChild(header);
        modal.appendChild(body);
        modal.appendChild(footer);
        overlay.appendChild(modal);

        this.wrapper.appendChild(overlay);

        // Focus textarea
        setTimeout(() => textarea.focus(), 50);

        // Close on backdrop click
        overlay.onclick = (e) => {
            if (e.target === overlay) overlay.remove();
        };
    }

    showStatusOverlay(message) {
        if (this.statusOverlay) {
            this.statusOverlay.querySelector('.immune-status-text').innerText = message;
            return;
        }

        const overlay = document.createElement('div');
        overlay.className = 'immune-status-overlay';

        overlay.innerHTML = `
            <div class="immune-spinner"></div>
            <div class="immune-status-text">${message}</div>
        `;

        this.wrapper.appendChild(overlay);
        this.statusOverlay = overlay;
    }

    hideStatusOverlay() {
        if (this.statusOverlay) {
            this.statusOverlay.remove();
            this.statusOverlay = null;
        }
    }

    async generateCanvas(prompt) {
        console.log("Generating with prompt:", prompt);
        this.showStatusOverlay("Submitting request to AI...");

        // 1. Submit Request
        try {
            const res = await fetch('/api/canvas/generate', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ prompt })
            });

            if (!res.ok) throw new Error("Failed to submit request");

            const data = await res.json();
            const reqId = data.req_id;

            this.showStatusOverlay("AI is dreaming up your design...");

            // 2. Poll for status
            this.pollStatus(reqId);

        } catch (e) {
            console.error(e);
            this.hideStatusOverlay();
            alert("Error: " + e.message);
        }
    }

    async pollStatus(reqId) {
        this.pollInterval = setInterval(async () => {
            try {
                const res = await fetch(`/api/canvas/status/${reqId}`);
                if (!res.ok) return;

                const data = await res.json();

                if (data.status === 'completed') {
                    clearInterval(this.pollInterval);
                    console.log("Generation completed", data.result);

                    // Parse result if needed (should be JSON object already)
                    let layout = data.result;
                    if (data.result.layout) layout = data.result.layout; // Handle wrapper if any

                    this.engine.load(layout);
                    this.sync();

                    this.hideStatusOverlay();

                } else if (data.status === 'failed') {
                    clearInterval(this.pollInterval);
                    this.hideStatusOverlay();
                    alert("Generation Failed.");
                }
            } catch (e) {
                console.error("Polling error", e);
                // Don't clear interval immediately on network blip
            }
        }, 2000);
    }

    sync() {
        const data = this.engine.toJSON();
        const event = new CustomEvent('block:update', {
            detail: {
                key: 'data',
                value: data
            },
            bubbles: true
        });
        this.container.dispatchEvent(event);
    }

    toggleFullScreen() {
        if (this.wrapper.classList.contains('immune-fullscreen')) {
            this.wrapper.classList.remove('immune-fullscreen');
            document.body.style.overflow = ''; // Restore scroll
        } else {
            this.wrapper.classList.add('immune-fullscreen');
            document.body.style.overflow = 'hidden'; // Prevent background scroll
        }

        // Force resize
        this.engine._resize();
    }

    _onKeyDown(e) {
        // Check if user is typing in an input
        if (e.target.tagName === 'INPUT' || e.target.tagName === 'TEXTAREA') return;

        // Escape to exit full screen
        if (e.key === 'Escape') {
            if (this.wrapper.classList.contains('immune-fullscreen')) {
                this.toggleFullScreen();
                return;
            }
        }

        // Check if mouse is over component? 
        // or check if we are active? For now, assume global if mounted (be careful with multiple blocks)
        // Ideally check if wrapper.contains(document.activeElement) or similar.
        // Or if mouse is over buffer.

        if ((e.metaKey || e.ctrlKey) && e.key === 'z') {
            e.preventDefault();
            if (e.shiftKey) this.redo();
            else this.undo();
        }
        else if ((e.metaKey || e.ctrlKey) && e.key === 'y') {
            e.preventDefault();
            this.redo();
        }
        else if (e.key === 'Backspace' || e.key === 'Delete') {
            if (this.engine && this.engine.selection) {
                e.preventDefault();
                this.engine.removeSelected();
                this.saveState();
            }
        }
    }

    destroy() {
        if (this.pollInterval) clearInterval(this.pollInterval);

        window.removeEventListener('keydown', this._onKeyDown);

        // Clean up toolbar and restore text formatting buttons
        this.hideToolbar();

        if (this.engine) {
            // this.engine.destroy();
        }
    }
}
