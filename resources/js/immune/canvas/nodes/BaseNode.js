/**
 * Abstract Scene Graph Node
 */
export class BaseNode {
    constructor(props = {}) {
        this.x = props.x || 0;
        this.y = props.y || 0;
        this.rotation = props.rotation || 0; // Degrees
        this.id = props.id || crypto.randomUUID();
        this.selected = false;
    }

    draw(ctx) {
        // Overlay
    }

    drawDebug(ctx) {
        ctx.strokeStyle = '#f00';
        ctx.lineWidth = 1;
        // This is generic, subclasses should implement better debug drawing
        ctx.strokeRect(this.x, this.y, 10, 10);
    }

    contains(x, y) {
        return false;
    }

    translate(dx, dy) {
        this.x += dx;
        this.y += dy;
    }

    toJSON() {
        return {
            id: this.id,
            x: this.x,
            y: this.y,
            rotation: this.rotation,
            type: this.constructor.type || 'base'
        };
    }
}
