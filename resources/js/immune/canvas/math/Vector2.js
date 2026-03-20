/**
 * 2D Vector Math
 */
export class Vector2 {
    constructor(x = 0, y = 0) {
        this.x = x;
        this.y = y;
    }

    add(v) {
        return new Vector2(this.x + v.x, this.y + v.y);
    }

    sub(v) {
        return new Vector2(this.x - v.x, this.y - v.y);
    }

    scale(s) {
        return new Vector2(this.x * s, this.y * s);
    }

    msg() {
        return Math.sqrt(this.x * this.x + this.y * this.y);
    }

    dist(v) {
        const dx = this.x - v.x;
        const dy = this.y - v.y;
        return Math.sqrt(dx * dx + dy * dy);
    }

    clone() {
        return new Vector2(this.x, this.y);
    }
}
