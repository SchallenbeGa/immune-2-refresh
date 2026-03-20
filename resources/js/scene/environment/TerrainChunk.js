
import * as THREE from 'three';

export class TerrainChunk {
    constructor(scene, terrainGen, biomeManager, chunkX, chunkZ, chunkSize) {
        this.scene = scene;
        this.terrainGen = terrainGen;
        this.biomeManager = biomeManager;
        this.chunkX = chunkX;
        this.chunkZ = chunkZ;
        this.chunkSize = chunkSize;

        // World coordinates of this chunk's center
        this.worldX = chunkX * chunkSize;
        this.worldZ = chunkZ * chunkSize;

        this.mesh = null;
        this.water = null;

        this.generate();
    }

    generate() {
        const res = 64; // Resolution per chunk
        const geo = new THREE.PlaneGeometry(this.chunkSize, this.chunkSize, res, res);

        // Offset logic: PlaneGeometry centers at 0,0. We need to offset vertex lookups by world position.
        // BUT we want the mesh itself to be positioned at worldX, worldZ.
        // So vertices are relative to 0,0 center.

        const pos = geo.attributes.position;
        const colors = [];

        for (let i = 0; i < pos.count; i++) {
            const lx = pos.getX(i); // Local X
            const ly = pos.getY(i); // Local Y (World Z relative)

            const wx = lx + this.worldX;
            const wz = -ly + this.worldZ; // Invert logic matches terrainGen assumption

            // Height
            const h = this.terrainGen.getTerrainHeight(wx, wz);
            pos.setZ(i, h);

            // Color
            const slope = this.terrainGen.getTerrainSlope(wx, wz);
            const noise = this.terrainGen.simplex2D(wx * 0.1, wz * 0.1);
            const isOnPath = this.terrainGen.isOnPath(wx, wz);

            const c = this.biomeManager.getTerrainColor(h, slope, noise, isOnPath);
            colors.push(c.r, c.g, c.b);
        }

        geo.setAttribute('color', new THREE.Float32BufferAttribute(colors, 3));
        geo.computeVertexNormals();

        const mat = new THREE.MeshStandardMaterial({
            vertexColors: true,
            roughness: 0.9,
            metalness: 0.1,
            flatShading: true
        });

        this.mesh = new THREE.Mesh(geo, mat);
        this.mesh.position.set(this.worldX, 0, this.worldZ);
        this.mesh.rotation.x = -Math.PI / 2;
        this.mesh.receiveShadow = true;

        this.scene.add(this.mesh);

        // Add Water Plane for this chunk if needed (simplified check: if any vertex < 0)
        // For now, infinite water plane is easier, but let's do chunked water to allow different water levels later?
        // Actually, a single giant water plane moving with player is improved performance usually.
        // But for "Smart" infinite, we'll skip per-chunk water for now and assume the global water handles it or we add a simple one.
    }

    dispose() {
        if (this.mesh) {
            this.scene.remove(this.mesh);
            this.mesh.geometry.dispose();
            this.mesh.material.dispose();
        }
    }
}
