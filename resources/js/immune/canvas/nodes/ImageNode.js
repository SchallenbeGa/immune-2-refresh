import { BaseNode } from './BaseNode';

/**
 * Image Node - displays images on the canvas
 */
export class ImageNode extends BaseNode {
    static get type() { return 'image'; }

    constructor(props) {
        super(props);
        this.src = props.src || '';
        this.w = props.w || 200;
        this.h = props.h || 150;
        this.fill = props.fill || '#f0f0f0'; // Background while loading

        // Image loading
        this.loaded = false;
        this.image = null;

        if (this.src) {
            this._loadImage();
        }
    }

    _loadImage() {
        this.image = new Image();
        this.image.crossOrigin = 'anonymous';

        this.image.onload = () => {
            this.loaded = true;
            // Maintain aspect ratio if only one dimension is set
            if (!this.w && !this.h) {
                this.w = this.image.naturalWidth;
                this.h = this.image.naturalHeight;
            } else if (!this.h) {
                this.h = (this.image.naturalHeight / this.image.naturalWidth) * this.w;
            } else if (!this.w) {
                this.w = (this.image.naturalWidth / this.image.naturalHeight) * this.h;
            }
        };

        this.image.onerror = () => {
            console.warn(`ImageNode: Failed to load image: ${this.src}`);
        };

        this.image.src = this.src;
    }

    draw(ctx) {
        ctx.save();
        const cx = this.x + this.w / 2;
        const cy = this.y + this.h / 2;
        ctx.translate(cx, cy);
        ctx.rotate((this.rotation * Math.PI) / 180);

        // Draw background placeholder
        ctx.fillStyle = this.fill;
        ctx.fillRect(-this.w / 2, -this.h / 2, this.w, this.h);

        // Draw image if loaded
        if (this.loaded && this.image) {
            ctx.drawImage(this.image, -this.w / 2, -this.h / 2, this.w, this.h);
        } else {
            // Loading placeholder
            ctx.fillStyle = '#999';
            ctx.font = '14px sans-serif';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'middle';
            ctx.fillText('Loading...', 0, 0);
        }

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
            src: this.src,
            w: this.w,
            h: this.h,
            fill: this.fill
        };
    }
}
