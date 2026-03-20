
import * as THREE from 'three';

export class BiomeManager {
    constructor() {
        this.initPalettes();
    }

    initPalettes() {
        this.colors = {
            deepWater: new THREE.Color(0x1a4b8c),
            shallowWater: new THREE.Color(0x4fc3f7),
            sandDry: new THREE.Color(0xe6dcb8),
            sandWet: new THREE.Color(0xc2b280),
            grassLight: new THREE.Color(0x8bc34a),
            grassDark: new THREE.Color(0x558b2f),
            rock: new THREE.Color(0x757575),
            stone: new THREE.Color(0x546e7a),
            snow: new THREE.Color(0xffffff),
            path: new THREE.Color(0x8d6e63),
            dirt: new THREE.Color(0x5d4037)
        };
    }

    /**
     * Get the terrain color for a specific point based on its attributes
     * @param {number} h - Height
     * @param {number} slope - Slope magnitude
     * @param {number} noise - Noise variation (-1 to 1)
     * @param {boolean} isOnPath - Whether the point is on a path
     * @returns {THREE.Color} - The calculated color
     */
    getTerrainColor(h, slope, noise, isOnPath) {
        const c = new THREE.Color();

        if (isOnPath && h > -0.5) {
            c.copy(this.colors.path);
            c.lerp(this.colors.dirt, noise * 0.2 + 0.2);
            return c;
        }

        if (h < -0.5) {
            // Underwater
            if (h > -1.5) {
                // Shallows / Foam
                c.copy(this.colors.shallowWater).lerp(this.colors.deepWater, (h + 0.5) / -1.0);
            } else {
                c.copy(this.colors.deepWater);
            }
        } else if (h < 1.2) {
            // Beach: Wet Sand -> Dry Sand
            if (h < 0.2) {
                c.copy(this.colors.sandWet);
            } else {
                const t = (h - 0.2) / 1.0;
                c.copy(this.colors.sandWet).lerp(this.colors.sandDry, t);
            }
        } else {
            // Land
            // Base Grass
            const grassMix = (noise + 1) * 0.5;
            c.copy(this.colors.grassDark).lerp(this.colors.grassLight, grassMix);

            // Rock (Slope based)
            if (slope > 0.6) {
                c.lerp(this.colors.rock, Math.min(1.0, (slope - 0.6) * 2.0));
            }

            // Stone & Snow (Height based)
            if (h > 8.0) {
                let stoneFactor = Math.min(1.0, (h - 8.0) * 0.5);
                c.lerp(this.colors.stone, stoneFactor);
            }
            if (h > 12.0) {
                let snowFactor = Math.min(1.0, (h - 12.0) * 0.5);
                if (slope > 0.8) snowFactor *= 0.5; // Snow doesn't stick to steep slopes
                c.lerp(this.colors.snow, snowFactor);
            }
        }

        return c;
    }

    /**
     * Helper to get biome type string for logic/audio
     */
    getBiomeType(h, slope) {
        if (h < -0.5) return 'WATER';
        if (h < 1.2) return 'BEACH';
        if (h > 12.0) return 'SNOW';
        if (h > 8.0) return 'MOUNTAIN';
        if (slope > 0.6) return 'CLIFF';
        return 'GRASS';
    }
}
