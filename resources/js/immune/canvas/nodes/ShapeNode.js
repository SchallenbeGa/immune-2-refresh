import { BaseNode } from './BaseNode';

export class RectNode extends BaseNode {
    static get type() { return 'rect'; }

    constructor(props) {
        super(props);
        this.w = props.w || 100;
        this.h = props.h || 100;
        this.fill = props.fill || '#334155';
        this.stroke = props.stroke || '#ffffff';
    }

    draw(ctx) {
        ctx.save();
        const cx = this.x + this.w / 2;
        const cy = this.y + this.h / 2;
        ctx.translate(cx, cy);
        ctx.rotate((this.rotation * Math.PI) / 180);

        ctx.fillStyle = this.fill;
        ctx.beginPath();
        // Draw centered at 0,0 relative to translation
        ctx.rect(-this.w / 2, -this.h / 2, this.w, this.h);
        ctx.fill();
        ctx.strokeStyle = this.stroke;
        ctx.stroke();

        // Draw selection outline if selected
        if (this.selected) {
            ctx.strokeStyle = '#3b82f6';
            ctx.lineWidth = 2;
            ctx.strokeRect(-this.w / 2, -this.h / 2, this.w, this.h);
        }

        ctx.restore();
    }

    contains(x, y) {
        // Transform point to local space
        const cx = this.x + this.w / 2;
        const cy = this.y + this.h / 2;

        // Translate to origin
        const dx = x - cx;
        const dy = y - cy;

        // Rotate backwards
        const rad = -(this.rotation * Math.PI) / 180;
        const lx = dx * Math.cos(rad) - dy * Math.sin(rad);
        const ly = dx * Math.sin(rad) + dy * Math.cos(rad);

        // Check AABB centered at 0
        return lx >= -this.w / 2 && lx <= this.w / 2 &&
            ly >= -this.h / 2 && ly <= this.h / 2;
    }

    toJSON() {
        return {
            ...super.toJSON(),
            w: this.w,
            h: this.h,
            fill: this.fill,
            stroke: this.stroke
        };
    }
}

export class CircleNode extends BaseNode {
    static get type() { return 'circle'; }

    constructor(props) {
        super(props);
        this.radius = props.radius || 50;
        this.fill = props.fill || '#334155';
        this.stroke = props.stroke || '#ffffff';
    }

    draw(ctx) {
        ctx.save();
        ctx.translate(this.x, this.y);
        ctx.rotate((this.rotation * Math.PI) / 180);

        ctx.fillStyle = this.fill;
        ctx.strokeStyle = this.stroke;
        ctx.beginPath();
        ctx.arc(0, 0, this.radius, 0, 2 * Math.PI);
        ctx.fill();
        ctx.stroke();

        if (this.selected) {
            ctx.strokeStyle = '#3b82f6';
            ctx.lineWidth = 2;
            ctx.stroke();
        }

        ctx.restore();
    }

    contains(x, y) {
        // Circle hit test is rotation invariant regardless of rotation around center
        // unless we support non-uniform scaling (ellipse), which we don't yet.
        const dx = x - this.x;
        const dy = y - this.y;
        return (dx * dx + dy * dy) <= (this.radius * this.radius);
    }

    toJSON() {
        return {
            ...super.toJSON(),
            radius: this.radius,
            fill: this.fill,
            stroke: this.stroke
        };
    }
}
