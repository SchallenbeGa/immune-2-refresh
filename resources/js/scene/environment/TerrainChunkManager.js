
import { TerrainChunk } from './TerrainChunk.js';

export class TerrainChunkManager {
    constructor(scene, terrainGen, biomeManager, player) {
        this.scene = scene;
        this.terrainGen = terrainGen;
        this.biomeManager = biomeManager;
        this.player = player;

        this.chunkSize = 100;
        this.viewDistance = 2; // Radius in chunks
        this.chunks = new Map();

        this.currentChunkX = null;
        this.currentChunkZ = null;
    }

    update() {
        if (!this.player) return;

        const pos = this.player.position;
        const cx = Math.floor(pos.x / this.chunkSize);
        const cz = Math.floor(pos.z / this.chunkSize);

        if (cx !== this.currentChunkX || cz !== this.currentChunkZ) {
            this.currentChunkX = cx;
            this.currentChunkZ = cz;
            this.updateChunks();
        }
    }

    updateChunks() {
        const keepKeys = new Set();

        for (let x = -this.viewDistance; x <= this.viewDistance; x++) {
            for (let z = -this.viewDistance; z <= this.viewDistance; z++) {
                const key = `${this.currentChunkX + x},${this.currentChunkZ + z}`;
                keepKeys.add(key);

                if (!this.chunks.has(key)) {
                    // Create
                    const chunk = new TerrainChunk(
                        this.scene,
                        this.terrainGen,
                        this.biomeManager,
                        this.currentChunkX + x,
                        this.currentChunkZ + z,
                        this.chunkSize
                    );
                    this.chunks.set(key, chunk);
                }
            }
        }

        // Cleanup old
        for (const [key, chunk] of this.chunks) {
            if (!keepKeys.has(key)) {
                chunk.dispose();
                this.chunks.delete(key);
            }
        }
    }
}
