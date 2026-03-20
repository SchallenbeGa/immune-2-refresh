/**
 * 3x3 Infinite Affinity Matrix
 * Used for coordinate transformations (Pan/Zoom).
 * [ a  c  e ]
 * [ b  d  f ]
 * [ 0  0  1 ]
 */
export class Matrix3 {
    constructor(a = 1, b = 0, c = 0, d = 1, e = 0, f = 0) {
        this.a = a; this.c = c; this.e = e;
        this.b = b; this.d = d; this.f = f;
    }

    /**
     * Translate (Pan)
     */
    translate(dx, dy) {
        return new Matrix3(
            this.a, this.b,
            this.c, this.d,
            this.e + dx * this.a + dy * this.c,
            this.f + dx * this.b + dy * this.d
        );
    }

    /**
     * Scale (Zoom)
     */
    scale(sx, sy) {
        return new Matrix3(
            this.a * sx, this.b * sx,
            this.c * sy, this.d * sy,
            this.e, this.f
        );
    }

    /**
     * Scale around a point
     */
    scaleAt(s, center) {
        return this.translate(center.x, center.y)
            .scale(s, s)
            .translate(-center.x, -center.y);
    }

    /**
     * Helper to get inverse (for screen-to-world)
     * Simplified for standard RST matrices
     */
    inverse() {
        const dt = this.a * this.d - this.b * this.c;
        if (dt === 0) return new Matrix3(); // Identity fallback

        return new Matrix3(
            this.d / dt, -this.b / dt,
            -this.c / dt, this.a / dt,
            (this.c * this.f - this.d * this.e) / dt,
            (this.b * this.e - this.a * this.f) / dt
        );
    }

    /**
     * Apply to a Point (Vector2)
     */
    apply(v) {
        return {
            x: this.a * v.x + this.c * v.y + this.e,
            y: this.b * v.x + this.d * v.y + this.f
        };
    }
}
