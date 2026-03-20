import { BaseNode } from './BaseNode';

/**
 * Line Node - represents a line between two points
 */
export class LineNode extends BaseNode {
    static get type() { return 'line'; }

    constructor(props) {
        super(props);
        // End point relative to start (x, y is start point from BaseNode)
        this.x2 = props.x2 || props.x + 100;
        this.y2 = props.y2 || props.y;
        this.stroke = props.stroke || '#ffffff';
        this.lineWidth = props.lineWidth || 2;
        // For selection and transforms, compute a bounding box
        this._updateBounds();
    }

    translate(dx, dy) {
        super.translate(dx, dy);
        this.x2 += dx;
        this.y2 += dy;
    }

    _updateBounds() {
        this.w = Math.abs(this.x2 - this.x);
        this.h = Math.abs(this.y2 - this.y);
    }

    draw(ctx) {
        ctx.save();
        ctx.strokeStyle = this.stroke;
        ctx.lineWidth = this.lineWidth;
        ctx.lineCap = 'round';

        ctx.beginPath();
        ctx.moveTo(this.x, this.y);
        ctx.lineTo(this.x2, this.y2);
        ctx.stroke();

        // Draw selection outline if selected
        if (this.selected) {
            ctx.strokeStyle = '#3b82f6';
            ctx.lineWidth = this.lineWidth + 2;
            ctx.stroke();
        }

        ctx.restore();
    }

    contains(x, y) {
        // Point-to-line distance check with tolerance
        const tolerance = 8;

        const dx = this.x2 - this.x;
        const dy = this.y2 - this.y;
        const lenSq = dx * dx + dy * dy;

        if (lenSq === 0) {
            // Line is a point
            const d = Math.sqrt((x - this.x) ** 2 + (y - this.y) ** 2);
            return d <= tolerance;
        }

        // Project point onto line segment
        let t = ((x - this.x) * dx + (y - this.y) * dy) / lenSq;
        t = Math.max(0, Math.min(1, t));

        const projX = this.x + t * dx;
        const projY = this.y + t * dy;

        const dist = Math.sqrt((x - projX) ** 2 + (y - projY) ** 2);
        return dist <= tolerance;
    }

    toJSON() {
        return {
            ...super.toJSON(),
            x2: this.x2,
            y2: this.y2,
            stroke: this.stroke,
            lineWidth: this.lineWidth
        };
    }
}
