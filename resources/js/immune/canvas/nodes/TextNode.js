import { BaseNode } from './BaseNode';

export class TextNode extends BaseNode {
    static get type() { return 'text'; }

    constructor(props) {
        super(props);
        this.text = props.text || 'Text';
        this.fontSize = props.fontSize || 16;
        this.fill = props.fill || '#ffffff';
        this.fontFamily = props.fontFamily || 'sans-serif';

        // Computed dimensions for Transformer support
        this._updateDimensions();
    }

    _updateDimensions() {
        // Estimate text dimensions (actual measurement happens in draw())
        this.w = this.text.length * (this.fontSize * 0.6);
        this.h = this.fontSize * 1.2;
    }

    draw(ctx) {
        ctx.save();
        ctx.translate(this.x, this.y);
        ctx.rotate((this.rotation * Math.PI) / 180);

        ctx.fillStyle = this.fill;
        ctx.font = `${this.fontSize}px ${this.fontFamily}`;
        ctx.fillText(this.text, 0, 0); // Draw at local 0,0 (which is x,y)

        if (this.selected) {
            ctx.strokeStyle = '#3b82f6';
            ctx.lineWidth = 1;
            // Approximate box for selection visualization
            // Ideally we measure text measureText() but for simple viz:
            const w = ctx.measureText(this.text).width;
            ctx.strokeRect(0, -this.fontSize, w, this.fontSize * 1.2);
        }

        ctx.restore();
    }

    // Improved hit detection considering rotation
    contains(x, y) {
        // Transform world point to local space relative to anchor (x,y)
        const dx = x - this.x;
        const dy = y - this.y;

        const rad = -(this.rotation * Math.PI) / 180;
        const lx = dx * Math.cos(rad) - dy * Math.sin(rad);
        const ly = dx * Math.sin(rad) + dy * Math.cos(rad);

        // Approximate dimensions
        // We can't access canvas context easily here to measure text without passing it in.
        // Assuming average char width * length roughly for hit test or just a fixed large box
        // Better: Store width/height when drawing? 
        // For now, use estimated width: char count * fontSize * 0.6
        const estWidth = this.text.length * (this.fontSize * 0.6);
        const estHeight = this.fontSize;

        // Check AABB in local space
        // Text is drawn at 0,0 baseline. So y goes from -fontSize to roughly 0 + descent
        return lx >= 0 && lx <= estWidth &&
            ly >= -estHeight && ly <= estHeight * 0.3;
    }

    toJSON() {
        return {
            ...super.toJSON(),
            text: this.text,
            fontSize: this.fontSize,
            fill: this.fill,
            fontFamily: this.fontFamily
        };
    }
}
