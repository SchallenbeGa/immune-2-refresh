import { Vector2 } from './math/Vector2';

export class Transformer {
    constructor(engine) {
        this.engine = engine;
        this.target = null;
        this.handleSize = 8;
        this.rotationHandleOffset = 30;
        this.color = '#3b82f6';

        // Handle Definitions
        // x, y are multipliers relative to center (-0.5 to 0.5)
        this.handles = {
            'tl': { x: -0.5, y: -0.5, cursor: 'nw-resize' },
            'tr': { x: 0.5, y: -0.5, cursor: 'ne-resize' },
            'bl': { x: -0.5, y: 0.5, cursor: 'sw-resize' },
            'br': { x: 0.5, y: 0.5, cursor: 'se-resize' },
            'mt': { x: 0, y: -0.5, cursor: 'n-resize' },
            'mb': { x: 0, y: 0.5, cursor: 's-resize' },
            'ml': { x: -0.5, y: 0, cursor: 'w-resize' },
            'mr': { x: 0.5, y: 0, cursor: 'e-resize' },
            'rot': { x: 0, y: -0.5, cursor: 'grab', isRot: true },
            // Line specific handles (no relative positions, calculated dynamically)
            'start': { cursor: 'cell' },
            'end': { cursor: 'cell' }
        };
    }

    attach(node) {
        this.target = node;
    }

    detach() {
        this.target = null;
    }

    draw(ctx) {
        if (!this.target) return;

        const node = this.target;
        const w = node.w || (node.radius * 2) || 100; // Text needs measure
        const h = node.h || (node.radius * 2) || 40;

        // Context is already transformed by Engine if we draw inside loop?
        // No, Engine loop restores context before drawing overlay/UI/Selection usually.
        // But here we want to draw in World Space or Screen Space?
        // To draw WITH the object rotation, easily, we should use the same transform.

        ctx.save();

        // Manual Transform to match target
        // We can re-use the target's internal transform logic or just replicate it:
        if (node.constructor.type === 'line') {
            this.drawLineHandles(ctx, node);
            ctx.restore();
            return;
        }

        const cx = node.x + (node.w ? node.w / 2 : 0); // Approx logic for rect/circle differences
        const cy = node.y + (node.h ? node.h / 2 : 0);

        // This logic heavily depends on how Node pivot/anchor works. 
        // Rect/Circle logic in previous step was:
        // Rect: x,y is top-left. Center is x+w/2.
        // Circle: x,y is center. 

        let tx = node.x;
        let ty = node.y;
        let tw = node.w;
        let th = node.h;

        if (node.constructor.type === 'rect') {
            tx += tw / 2;
            ty += th / 2;
        } else if (node.constructor.type === 'circle') {
            // Circle x,y is center
            tw = node.radius * 2;
            th = node.radius * 2;
        } else if (node.constructor.type === 'text') {
            // Text now has w/h computed from fontSize and text length
            // Text x,y is anchor point; adjust for center-based transforms
            if (!tw || !th) {
                tw = 100; // fallback
                th = 20;
            }
            tx += tw / 2;
            ty -= th / 2; // Text baseline adjustment
        }

        ctx.translate(tx, ty);
        ctx.rotate((node.rotation * Math.PI) / 180);

        // Draw Selection Box
        ctx.strokeStyle = this.color;
        ctx.lineWidth = 1;
        ctx.strokeRect(-tw / 2, -th / 2, tw, th);

        // Draw Handles
        ctx.fillStyle = '#fff';
        ctx.strokeStyle = this.color;
        ctx.lineWidth = 1;

        for (const [key, def] of Object.entries(this.handles)) {
            // Skip line handles for non-line objects
            if (key === 'start' || key === 'end') continue;

            let hx = def.x * tw;
            let hy = def.y * th;

            if (def.isRot) {
                hy -= this.rotationHandleOffset;
                // Connector line
                ctx.beginPath();
                ctx.moveTo(0, -th / 2);
                ctx.lineTo(0, hy);
                ctx.stroke();
            }

            ctx.beginPath();
            if (def.isRot) {
                ctx.arc(hx, hy, this.handleSize / 2, 0, Math.PI * 2);
            } else {
                ctx.rect(hx - this.handleSize / 2, hy - this.handleSize / 2, this.handleSize, this.handleSize);
            }
            ctx.fill();
            ctx.stroke();
        }

        ctx.restore();
    }

    drawLineHandles(ctx, node) {
        ctx.save();
        // For line, we draw directly in world space context? 
        // Or we respect its transform if it has one.
        // BaseNode translation is applied by Engine before calling this?
        // No, Engine loop: ctx.save, node.draw(), ctx.restore().
        // Transformer.draw() is called separately, usually after all nodes.
        // So we are in World Space (viewport transformed).

        const pad = this.handleSize;
        ctx.fillStyle = '#fff';
        ctx.strokeStyle = this.color;
        ctx.lineWidth = 1;

        // Draw dashed line between points to show connection clearly
        ctx.beginPath();
        ctx.setLineDash([5, 5]);
        ctx.moveTo(node.x, node.y);
        ctx.lineTo(node.x2, node.y2);
        ctx.stroke();
        ctx.setLineDash([]);

        // Start Handle
        ctx.beginPath();
        ctx.arc(node.x, node.y, pad / 2, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();

        // End Handle
        ctx.beginPath();
        ctx.arc(node.x2, node.y2, pad / 2, 0, Math.PI * 2);
        ctx.fill();
        ctx.stroke();

        ctx.restore();
    }

    hitTest(x, y) {
        if (!this.target) return null;

        const node = this.target;
        // Need to hit test in Local Space of the object (unrotated)

        if (node.constructor.type === 'line') {
            const pad = this.handleSize;
            // Dist to start
            if (Math.hypot(x - node.x, y - node.y) <= pad) return { handle: 'start', cursor: 'cell' };
            // Dist to end
            if (Math.hypot(x - node.x2, y - node.y2) <= pad) return { handle: 'end', cursor: 'cell' };
            return null;
        }

        let tw = node.w;
        let th = node.h;

        // 1. World to Object Local
        let tx = node.x;
        let ty = node.y;

        if (node.constructor.type === 'rect') {
            tx += tw / 2;
            ty += th / 2;
        } else if (node.constructor.type === 'circle') {
            tw = node.radius * 2;
            th = node.radius * 2;
        }

        // Vector from Center to Point
        // ... (rest of logic) ...

        const dx = x - tx;
        const dy = y - ty;

        // Rotate backwards
        const rad = -(node.rotation * Math.PI) / 180;
        const lx = dx * Math.cos(rad) - dy * Math.sin(rad);
        const ly = dx * Math.sin(rad) + dy * Math.cos(rad);

        // Check handles
        const pad = this.handleSize; // generous hit area

        for (const [key, def] of Object.entries(this.handles)) {
            if (key === 'start' || key === 'end') continue;

            let hx = def.x * tw;
            let hy = def.y * th;

            if (def.isRot) hy -= this.rotationHandleOffset;

            // Simple box distance check
            if (Math.abs(lx - hx) <= pad && Math.abs(ly - hy) <= pad) {
                return { handle: key, cursor: def.cursor };
            }
        }

        return null;
    }

    handleDrag(handleKey, delta) {
        if (!this.target) return;

        const node = this.target;

        // Line Endpoints
        if (handleKey === 'start') {
            node.x += delta.x; // We need to ensure we are passing delta correctly or absolute position?
            node.y += delta.y; // The engine passes delta (dx, dy).
            return;
        }
        if (handleKey === 'end') {
            node.x2 += delta.x;
            node.y2 += delta.y;
            return;
        }

        // Rotation
        if (handleKey === 'rot') {
            // For rotation, delta isn't enough. We need absolute mouse position or calculate angle.
            // But handleDrag interface currently only passes delta (dx, dy).
            // We need to look at how Engine calls this. 
            // Ideally we pass the current World Mouse Position.
            // Let's assume delta is actually { x: currentMouseX, y: currentMouseY } if we treat it specially 
            // OR we change the signature to handleDrag(handleKey, currentMouse, startMouse)

            // Simplification: We will pass currentWorldMouse as second arg from Engine
            // So `delta` here is treated as `worldMouse`.
            const mouse = delta;
            const cx = node.x + (node.w ? node.w / 2 : 0);
            const cy = node.y + (node.h ? node.h / 2 : 0);

            const angle = Math.atan2(mouse.y - cy, mouse.x - cx) * (180 / Math.PI);
            // Offset by -90 because handle is at top (-y)
            node.rotation = angle + 90;
            return;
        }

        // Resizing
        // This is complex for rotated objects. 
        // Simple approach: Only support unrotated resizing OR aligned resizing.
        // Better: Project delta onto local axes.

        // Get Local Delta
        const rad = -(node.rotation * Math.PI) / 180;
        const dx = delta.x * Math.cos(rad) - delta.y * Math.sin(rad);
        const dy = delta.x * Math.sin(rad) + delta.y * Math.cos(rad);

        // Apply based on handle
        if (handleKey.includes('e')) { // Right
            if (node.w !== undefined) node.w += dx;
            else if (node.radius) node.radius += dx / 2;
        }
        if (handleKey.includes('w')) { // Left
            if (node.w !== undefined) {
                node.w -= dx;
                // We also need to move x, taking rotation into account!
                // Local shift -dx
                const shiftX = dx * Math.cos(-rad);
                const shiftY = dx * Math.sin(-rad);
                node.x += shiftX;
                node.y += shiftY;
            }
        }
        if (handleKey.includes('s')) { // Bottom
            if (node.h !== undefined) node.h += dy;
        }
        if (handleKey.includes('n')) { // Top
            if (node.h !== undefined) {
                node.h -= dy;
                // Local shift -dy (y axis)
                // Y-axis vector is (-sin, cos) for positive rotation? 
                // Let's use standard rotation matrix for vector (0, dy) rotated by node.rotation
                const rotRad = (node.rotation * Math.PI) / 180;
                // Move origin by dy
                const shiftX = dy * Math.sin(rotRad); // vector (0,1) rotated is (-sin, cos) ?? Wait. 
                // Rotated Y unit vector: (-sin(a), cos(a))
                const shiftY = dy * Math.cos(rotRad);

                node.x += shiftX;
                node.y += shiftY;
            }
        }
    }
}
