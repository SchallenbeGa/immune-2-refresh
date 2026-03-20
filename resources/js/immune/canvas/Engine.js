import { Logger } from '@immune/debug/Logger';
import { Bus } from '@immune/events/Bus';
import { Config } from '@immune/config';
import { Matrix3 } from './math/Matrix3';
import { Vector2 } from './math/Vector2';

import { Input } from './Input';
import { RectNode, CircleNode } from './nodes/ShapeNode';
import { LineNode } from './nodes/LineNode';
import { ImageNode } from './nodes/ImageNode';
import { TextNode } from './nodes/TextNode';
import { Transformer } from './Transformer';
import { ColorUtils } from '../utils/ColorUtils';

/**
 * The Visual Cortex.
 * Manages the infinite canvas loop.
 */
export class Engine {
    constructor(containerId) {
        this.container = document.getElementById(containerId);
        if (!this.container) {
            Logger.error(`Canvas container [${containerId}] not found!`);
            return;
        }

        this.canvas = document.createElement('canvas');
        this.ctx = this.canvas.getContext('2d');
        this.container.appendChild(this.canvas);

        // State
        this.nodes = []; // Scene Graph
        this.transform = new Matrix3();
        this.isDirty = true;

        // Input State
        this.isDragging = false;
        this.lastMouse = new Vector2();

        // Modules
        this.transformer = new Transformer(this);

        // Bindings
        this._resize = this._resize.bind(this);
        this._loop = this._loop.bind(this);
        this._onPointerDown = this._onPointerDown.bind(this);
        this._onPointerMove = this._onPointerMove.bind(this);
        this._onPointerUp = this._onPointerUp.bind(this);
        this._onWheel = this._onWheel.bind(this);


        // Events
        this.listeners = {};

        this._init();
    }

    _init() {
        window.addEventListener('resize', this._resize);
        this.canvas.addEventListener('pointerdown', this._onPointerDown);
        window.addEventListener('pointermove', this._onPointerMove); // Window to catch drags outside
        window.addEventListener('pointerup', this._onPointerUp);
        this.canvas.addEventListener('wheel', this._onWheel, { passive: false });

        this._resize();
        this._loop();

        Logger.canvas("Engine Initialized.");
    }

    on(event, callback) {
        if (!this.listeners[event]) this.listeners[event] = [];
        this.listeners[event].push(callback);
    }

    emit(event, data) {
        if (this.listeners[event]) {
            this.listeners[event].forEach(cb => cb(data));
        }
    }

    /**
     * Add a node to the scene.
     */
    add(node) {
        this.nodes.push(node);
        this.isDirty = true;
    }

    /**
     * Load scene from data
     */
    load(data) {
        if (!data) return;

        // Clear existing
        this.nodes = [];
        this.selection = null;
        this.transformer.detach();

        // Load new
        // data can be { nodes: [...] } or just an array or custom format
        // adjust based on expectation. DesignBlock passes `this.props.data`
        const nodes = data.nodes || (Array.isArray(data) ? data : []);

        nodes.forEach(nodeData => {
            switch (nodeData.type) {
                case 'rect':
                    this.add(new RectNode(nodeData));
                    break;
                case 'circle':
                    this.add(new CircleNode(nodeData));
                    break;
                case 'text':
                    this.add(new TextNode(nodeData));
                    break;
                case 'line':
                    this.add(new LineNode(nodeData));
                    break;
                case 'image':
                    this.add(new ImageNode(nodeData));
                    break;
                default:
                    console.warn(`Unknown node type: ${nodeData.type}`);
            }
        });

        this.isDirty = true;
        Logger.canvas("Engine Loaded Data.");
    }

    /**
     * Serialize scene
     */
    toJSON() {
        return {
            nodes: this.nodes.map(node => node.toJSON())
        };
    }

    /**
     * The Render Loop.
     */
    _loop() {
        requestAnimationFrame(this._loop);

        if (!this.isDirty && !Config.DEBUG.ENABLED) return;

        // Clear
        if (Config.CANVAS.BACKGROUND_COLOR === 'transparent') {
            this.ctx.clearRect(0, 0, this.width, this.height);
        } else {
            this.ctx.fillStyle = Config.CANVAS.BACKGROUND_COLOR;
            this.ctx.fillRect(0, 0, this.width, this.height);
        }

        // Save Context for World Transform
        this.ctx.save();

        // Apply Matrix: T * S
        // ctx.setTransform(a, b, c, d, e, f)
        this.ctx.setTransform(
            this.transform.a, this.transform.b,
            this.transform.c, this.transform.d,
            this.transform.e, this.transform.f
        );

        // Draw Grid (Optional optimization: only draw visible)
        // this._drawGrid();

        // Draw Nodes
        for (const node of this.nodes) {
            node.draw(this.ctx);
            // Debug hit boxes handled by node itself or separate pass
        }

        // Draw Transformer (Handles)
        this.transformer.draw(this.ctx);

        this.ctx.restore();

        this.isDirty = false;
    }

    _resize() {
        const rect = this.container.getBoundingClientRect();
        this.width = rect.width;
        this.height = rect.height;
        this.canvas.width = this.width;
        this.canvas.height = this.height;
        this.isDirty = true;
    }

    // --- Input Handling ---

    _onPointerDown(e) {
        this.lastMouse = new Vector2(e.clientX, e.clientY);

        // Spacebar pan or Middle Click
        if (Input.isPressed('Space') || e.button === 1) {
            this.isDragging = true;
            this.container.style.cursor = 'grabbing';
            return;
        }

        // Left Click - Selection / Hit Test
        if (e.button === 0) {
            const worldPos = this.getWorldPosition(e.clientX, e.clientY);

            // 1. Check Transformer Handles first
            const handleHit = this.transformer.hitTest(worldPos.x, worldPos.y);
            if (handleHit) {
                this.activeHandle = handleHit;
                this.isDraggingHandle = true;
                return;
            }

            // 2. Check Selection
            const hitNode = this.hitTest(worldPos.x, worldPos.y);

            if (hitNode) {
                this.select(hitNode);
                this.isDraggingNode = true; // Primitive drag start
            } else {
                this.deselect();
            }
        }
    }

    _onPointerMove(e) {
        const current = new Vector2(e.clientX, e.clientY);
        const delta = current.sub(this.lastMouse);
        this.lastMouse = current;

        const worldCurrent = this.getWorldPosition(e.clientX, e.clientY);

        // Update Cursor for handles
        if (!this.isDragging && !this.isDraggingNode && !this.isDraggingHandle) {
            const handleHit = this.transformer.hitTest(worldCurrent.x, worldCurrent.y);
            if (handleHit) {
                this.container.style.cursor = handleHit.cursor;
            } else {
                this.container.style.cursor = 'default';
            }
        }

        // Pan
        if (this.isDragging) {
            this.transform = this.transform.translate(delta.x, delta.y);
            this.isDirty = true;
            return;
        }

        // Drag Handle (Resize/Rotate)
        if (this.isDraggingHandle && this.activeHandle && this.selection) {
            if (this.activeHandle.handle === 'rot') {
                this.transformer.handleDrag('rot', worldCurrent);
            } else {
                // Resize needs World Delta (removing scale effect of camera)
                const scale = this.transform.a;
                const dx = delta.x / scale;
                const dy = delta.y / scale;
                this.transformer.handleDrag(this.activeHandle.handle, { x: dx, y: dy });
            }

            this.isDirty = true;
            this.emit('node:modified', this.selection);
            return;
        }

        // Drag Node (Move)
        if (this.isDraggingNode && this.selection) {
            // Transform delta to world space delta (scale only)
            // Assuming uniform scale for now
            const scale = this.transform.a;
            const dx = delta.x / scale;
            const dy = delta.y / scale;

            this.selection.translate(dx, dy);

            // Check contrast if text
            this.resolveContrast(this.selection);

            this.isDirty = true;
            this.emit('node:modified', this.selection);
        }
    }


    removeSelected() {
        if (!this.selection) return;
        const index = this.nodes.indexOf(this.selection);
        if (index > -1) {
            this.nodes.splice(index, 1);
            this.deselect();
            this.isDirty = true;
        }
    }

    bringToFront() {
        if (!this.selection) return;
        const index = this.nodes.indexOf(this.selection);
        if (index > -1 && index < this.nodes.length - 1) {
            this.nodes.splice(index, 1);
            this.nodes.push(this.selection);
            this.isDirty = true;
        }
    }

    sendToBack() {
        if (!this.selection) return;
        const index = this.nodes.indexOf(this.selection);
        if (index > 0) {
            this.nodes.splice(index, 1);
            this.nodes.unshift(this.selection);
            this.isDirty = true;
        }
    }

    _onPointerUp(e) {
        this.isDragging = false;
        this.isDraggingNode = false;
        this.isDraggingHandle = false;
        this.activeHandle = null;
        this.container.style.cursor = 'default';

        if (this.selection) {
            this.emit('selection:updated', this.selection); // Final commit
        }
    }

    _onWheel(e) {
        e.preventDefault();
        // Zoom
        const zoomSpeed = 0.001;
        const factor = 1 - e.deltaY * zoomSpeed;

        const mouse = new Vector2(e.offsetX, e.offsetY);

        // Get mouse in World Space before zoom
        const inv = this.transform.inverse();
        const worldMouse = inv.apply(mouse);

        // Apply zoom
        this.transform = this.transform.scaleAt(factor, worldMouse);

        this.isDirty = true;
    }

    // --- Selection & Helpers ---

    resolveContrast(node) {
        if (!(node instanceof TextNode)) return;

        // Find shapes underneath
        // Simple check: center of text
        const textCx = node.x + (node.w || 0) / 2;
        const textCy = node.y + (node.h || 0) / 2;

        let foundShape = null;

        // Reverse iterate (top to bottom) but skip the node itself
        for (let i = this.nodes.length - 1; i >= 0; i--) {
            const shape = this.nodes[i];
            if (shape === node) continue;

            if (shape.contains(textCx, textCy)) {
                foundShape = shape;
                break; // Found top-most shape
            }
        }

        if (foundShape && foundShape.fill) {
            // Determine luminance
            const isBright = ColorUtils.isBright(foundShape.fill);
            node.fill = isBright ? '#000000' : '#ffffff';
        } else {
            // Default to white on empty canvas (assuming dark mode)
            node.fill = '#ffffff';
        }
    }

    hitTest(x, y) {
        // Reverse iterate to hit top-most
        for (let i = this.nodes.length - 1; i >= 0; i--) {
            if (this.nodes[i].contains(x, y)) {
                return this.nodes[i];
            }
        }
        return null;
    }

    select(node) {
        if (this.selection === node) return;

        // Deselect current
        if (this.selection) this.selection.selected = false;

        // Select new
        this.selection = node;
        node.selected = true;
        this.transformer.attach(node);
        this.isDirty = true;

        this.emit('selection:created', node);
        this.emit('selection:updated', node);
    }

    deselect() {
        if (!this.selection) return;
        this.selection.selected = false;
        this.selection = null;
        this.transformer.detach();
        this.isDirty = true;
        this.emit('selection:cleared');
    }

    getWorldPosition(clientX, clientY) {
        const rect = this.canvas.getBoundingClientRect();
        const x = clientX - rect.left;
        const y = clientY - rect.top;
        const inv = this.transform.inverse();
        const vec = inv.apply(new Vector2(x, y));
        return { x: vec.x, y: vec.y };
    }
}
