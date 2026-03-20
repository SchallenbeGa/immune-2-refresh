/**
 * Seeded Random Number Generator
 * Uses Mulberry32 algorithm for fast, deterministic results
 */
export class SeededRandom {
    constructor(seed) {
        this.seed = seed || Date.now();
        // Initialize state
        this.state = this.seed;
    }

    /**
     * Returns a float between 0 and 1
     */
    random() {
        this.state += 0x6D2B79F5;
        let t = this.state;
        t = Math.imul(t ^ (t >>> 15), t | 1);
        t ^= t + Math.imul(t ^ (t >>> 7), t | 61);
        return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
    }

    /**
     * Returns a float between min and max
     */
    range(min, max) {
        return min + this.random() * (max - min);
    }

    /**
     * Returns an integer between min and max (inclusive)
     */
    int(min, max) {
        return Math.floor(this.range(min, max + 1));
    }

    /**
     * Returns a new seed derived from current state
     */
    next() {
        return Math.floor(this.random() * 2147483647);
    }
}
