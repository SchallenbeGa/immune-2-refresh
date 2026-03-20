/**
 * Terrain Module - Enhanced & Seeded
 * Handles terrain generation with organic noise, animated water, and biome blending
 */
import * as THREE from 'three';
import { createNoise2D } from 'simplex-noise';
import { BiomeManager } from './BiomeManager.js';

export class TerrainGenerator {
    constructor(seed, rng) {
        this.rng = rng;
        this.grad3 = [
            [1, 1, 0], [-1, 1, 0], [1, -1, 0], [-1, -1, 0],
            [1, 0, 1], [-1, 0, 1], [1, 0, -1], [-1, 0, -1],
            [0, 1, 1], [0, -1, 1], [0, 1, -1], [0, -1, -1]
        ];

        // Seeded Permutation Table
        this.perm = new Uint8Array(512);
        this.permMod12 = new Uint8Array(512);

        const p = [];
        for (let i = 0; i < 256; i++) p[i] = i;

        // Shuffle using seeded RNG
        for (let i = 255; i > 0; i--) {
            // Use rng.random() instead of Math.random()
            const j = Math.floor(this.rng.random() * (i + 1));
            [p[i], p[j]] = [p[j], p[i]];
        }

        for (let i = 0; i < 512; i++) {
            this.perm[i] = p[i & 255];
            this.permMod12[i] = this.perm[i] % 12;
        }

        // State for water animation
        this.waterMesh = null;
        this.waterTime = 0;
        this.biomeManager = new BiomeManager();
    }

    simplex2D(x, y) {
        const s = (x + y) * this.F2;
        const i = Math.floor(x + s);
        const j = Math.floor(y + s);
        const t = (i + j) * this.G2;
        const X0 = i - t, Y0 = j - t;
        const x0 = x - X0, y0 = y - Y0;

        let i1, j1;
        if (x0 > y0) { i1 = 1; j1 = 0; }
        else { i1 = 0; j1 = 1; }

        const x1 = x0 - i1 + this.G2;
        const y1 = y0 - j1 + this.G2;
        const x2 = x0 - 1.0 + 2.0 * this.G2;
        const y2 = y0 - 1.0 + 2.0 * this.G2;

        const ii = i & 255, jj = j & 255;
        const gi0 = this.permMod12[ii + this.perm[jj]];
        const gi1 = this.permMod12[ii + i1 + this.perm[jj + j1]];
        const gi2 = this.permMod12[ii + 1 + this.perm[jj + 1]];

        let n0 = 0, n1 = 0, n2 = 0;

        let t0 = 0.5 - x0 * x0 - y0 * y0;
        if (t0 >= 0) {
            t0 *= t0;
            n0 = t0 * t0 * (this.grad3[gi0][0] * x0 + this.grad3[gi0][1] * y0);
        }
        let t1 = 0.5 - x1 * x1 - y1 * y1;
        if (t1 >= 0) {
            t1 *= t1;
            n1 = t1 * t1 * (this.grad3[gi1][0] * x1 + this.grad3[gi1][1] * y1);
        }
        let t2 = 0.5 - x2 * x2 - y2 * y2;
        if (t2 >= 0) {
            t2 *= t2;
            n2 = t2 * t2 * (this.grad3[gi2][0] * x2 + this.grad3[gi2][1] * y2);
        }

        return 70.0 * (n0 + n1 + n2);
    }

    /**
     * Fractal Brownian Motion (Multi-octave noise)
     */
    fbm(x, z, octaves = 4, persistence = 0.5, lacunarity = 2.0) {
        let total = 0;
        let frequency = 1;
        let amplitude = 1;
        let maxValue = 0;  // Used for normalizing result to 0.0 - 1.0
        for (let i = 0; i < octaves; i++) {
            total += this.simplex2D(x * frequency, z * frequency) * amplitude;
            maxValue += amplitude;
            amplitude *= persistence;
            frequency *= lacunarity;
        }
        return total / maxValue;
    }

    /**
     * Get terrain height at given world coordinates
     */
    getTerrainHeight(x, z) {
        // 1. Base Ground (FBM for organic feel)
        // Scale input significantly to get large features
        let h = this.fbm(x * 0.008, z * 0.008, 3, 0.5, 2.2) * 12.0;

        // Add minimal high-frequency noise for surface roughness
        h += this.simplex2D(x * 0.05, z * 0.05) * 0.2;

        // 2. Island Falloff (Circular Mask)
        const dist = Math.sqrt(x * x + z * z);
        const islandRadius = 85;
        // Smooth falloff
        if (dist > islandRadius) {
            const opacity = Math.max(0, 1.0 - (dist - islandRadius) / 20.0);
            // Blend height to -5 (depth) as we go out
            h = h * opacity + (-5.0 * (1.0 - opacity));
        }

        // 3. Path Flattening Logic (Keep path relatively smooth)
        if (this.isOnPath(x, z)) {
            // Smoothly flatten towards 0.5
            h = h * 0.2 + 0.5;
        }

        return h;
    }

    getTerrainSlope(x, z) {
        const h = this.getTerrainHeight(x, z);
        const offset = 0.5;
        const hx = this.getTerrainHeight(x + offset, z);
        const hz = this.getTerrainHeight(x, z + offset);
        // Calculate slope magnitude
        return Math.sqrt(Math.pow(hx - h, 2) + Math.pow(hz - h, 2)) / offset;
    }

    isOnPath(x, z) {
        const dist = Math.sqrt(x * x + z * z);

        // Center winding path
        const pathWave = Math.sin(z * 0.05) * 8;
        const centerPathDist = Math.abs(x - pathWave);
        if (centerPathDist < 3.5) return true;

        // Circular perimeter path
        const circlePathRadius = 55;
        const circlePathDist = Math.abs(dist - circlePathRadius);
        if (circlePathDist < 3.0 && dist > 20) return true; // Narrower circle

        // Connection paths
        const connectionWidth = 3.5;
        if (Math.abs(x) < connectionWidth && Math.abs(z) > 15 && dist < 65) return true;

        return false;
    }

    createWater(scene) {
        const waterGeo = new THREE.PlaneGeometry(2000, 2000, 32, 32);

        const waterMat = new THREE.ShaderMaterial({
            uniforms: {
                uTime: { value: 0 },
                uColorA: { value: new THREE.Color(0x0099ff) }, // Brighter Blue
                uColorB: { value: new THREE.Color(0x004488) }  // Deep Blue
            },
            vertexShader: `
                uniform float uTime;
                varying vec2 vUv;
                varying float vElevation;
                void main() {
                    vUv = uv;
                    vec3 pos = position;
                    float wave = sin(pos.x * 0.02 + uTime * 0.5) * 0.8 + 
                                 cos(pos.y * 0.03 + uTime * 0.4) * 0.8;
                    pos.z += wave;
                    vElevation = wave;
                    gl_Position = projectionMatrix * modelViewMatrix * vec4(pos, 1.0);
                }
            `,
            fragmentShader: `
                uniform vec3 uColorA;
                uniform vec3 uColorB;
                uniform float uTime;
                varying vec2 vUv;
                varying float vElevation;
                void main() {
                    // Simple foam edge based on approximate depth or noise could be added
                    // For now, gradient based on wave height
                    float mixStrength = smoothstep(-1.0, 1.0, vElevation);
                    vec3 color = mix(uColorB, uColorA, mixStrength);
                    
                    // Sparkle
                    // float sparkle = step(0.95, sin(vUv.x * 100.0 + uTime) * cos(vUv.y * 100.0));
                    // color += vec3(sparkle * 0.3);
                    
                    gl_FragColor = vec4(color, 0.75); // Slightly more transparent
                }
            `,
            transparent: true,
            side: THREE.DoubleSide
        });

        this.waterMesh = new THREE.Mesh(waterGeo, waterMat);
        this.waterMesh.rotation.x = -Math.PI / 2;
        this.waterMesh.position.y = -1.2; // Slightly higher
        // this.waterMesh.receiveShadow = true; // Transparent usually looks weird with standard shadow map without custom depth
        scene.add(this.waterMesh);
        return this.waterMesh;
    }

    updateWater(dt) {
        if (this.waterMesh) {
            this.waterTime += dt;
            this.waterMesh.material.uniforms.uTime.value = this.waterTime;
        }
    }

    createEnvironment(scene, walkables) {
        const water = this.createWater(scene);

        // Terrain Mesh - Increased res for better Vertex Color gradients
        const size = 180;
        const res = 200;
        const geo = new THREE.PlaneGeometry(size, size, res, res);

        const pos = geo.attributes.position;
        const colors = [];

        for (let i = 0; i < pos.count; i++) {
            const x = pos.getX(i);
            const y = pos.getY(i);

            // Calc Height
            const h = this.getTerrainHeight(x, -y);
            pos.setZ(i, h);

            const slope = this.getTerrainSlope(x, -y);
            const noise = this.simplex2D(x * 0.1, -y * 0.1);
            const isOnPath = this.isOnPath(x, -y);

            // Delegate to BiomeManager
            const c = this.biomeManager.getTerrainColor(h, slope, noise, isOnPath);

            colors.push(c.r, c.g, c.b);
        } geo.setAttribute('color', new THREE.Float32BufferAttribute(colors, 3));

        // Recompute normals for lighting
        geo.computeVertexNormals();

        const mat = new THREE.MeshStandardMaterial({
            vertexColors: true,
            roughness: 0.9,
            metalness: 0.1,
            flatShading: true // Keep low poly style but with rich colors
        });

        const ground = new THREE.Mesh(geo, mat);
        ground.rotation.x = -Math.PI / 2;
        ground.receiveShadow = true;
        ground.castShadow = true;
        scene.add(ground);

        walkables.push(ground);

        return { water, ground };
    }

    createDistantTerrain(scene) {
        const distantGroup = new THREE.Group();

        // Mountain layers needed seeded random for placement
        const layers = [
            { radius: 500, count: 30, heightRange: [120, 250], color: 0x4a5568, opacity: 1.0 },
            { radius: 700, count: 40, heightRange: [180, 350], color: 0x6b7280, opacity: 0.8 },
            { radius: 900, count: 50, heightRange: [250, 450], color: 0x9ca3af, opacity: 0.6 }
        ];

        layers.forEach((layer, layerIndex) => {
            for (let i = 0; i < layer.count; i++) {
                // Seeded angle logic
                // Ensure looping noise or random placement is deterministic
                const angle = (i / layer.count) * Math.PI * 2 + layerIndex * 0.3;

                // Use RNG
                const radiusVar = layer.radius + (this.rng.random() - 0.5) * 100;
                const x = Math.cos(angle) * radiusVar;
                const z = Math.sin(angle) * radiusVar;

                const width = 80 + this.rng.random() * 120;
                const height = layer.heightRange[0] + this.rng.random() * (layer.heightRange[1] - layer.heightRange[0]);

                const geo = new THREE.ConeGeometry(width, height, 5 + Math.floor(this.rng.random() * 3));

                // Deform
                const posAttr = geo.attributes.position;
                for (let v = 0; v < posAttr.count; v++) {
                    const vx = posAttr.getX(v);
                    const vy = posAttr.getY(v);
                    const vz = posAttr.getZ(v);
                    const noise = this.simplex2D(vx * 0.02 + i, vz * 0.02) * 15;
                    posAttr.setX(v, vx + noise);
                    posAttr.setZ(v, vz + noise * 0.7);
                }
                geo.computeVertexNormals();

                const mat = new THREE.MeshStandardMaterial({
                    color: layer.color,
                    roughness: 1.0,
                    flatShading: true,
                    transparent: layer.opacity < 1,
                    opacity: layer.opacity
                });

                const mesh = new THREE.Mesh(geo, mat);
                mesh.position.set(x, height / 2 - 30, z);
                mesh.rotation.y = this.rng.random() * Math.PI;
                mesh.scale.set(
                    1 + this.rng.random() * 0.4,
                    0.8 + this.rng.random() * 0.4,
                    1 + this.rng.random() * 0.4
                );

                distantGroup.add(mesh);

                // Snow caps
                if (height > 280) {
                    const snowGeo = new THREE.ConeGeometry(width * 0.3, height * 0.2, 5);
                    const snowMat = new THREE.MeshStandardMaterial({
                        color: 0xe8e8e8,
                        roughness: 0.8,
                        flatShading: true,
                        transparent: layer.opacity < 1,
                        opacity: layer.opacity
                    });
                    const snow = new THREE.Mesh(snowGeo, snowMat);
                    snow.position.set(x, height * 0.75, z);
                    snow.rotation.y = mesh.rotation.y;
                    distantGroup.add(snow);
                }
            }
        });

        // Fog plane
        const fogGeo = new THREE.PlaneGeometry(3000, 200);
        const fogMat = new THREE.MeshBasicMaterial({
            color: 0x1a1a2e,
            transparent: true,
            opacity: 0.3,
            side: THREE.DoubleSide
        });
        const fog = new THREE.Mesh(fogGeo, fogMat);
        fog.position.set(0, 30, 0);
        fog.rotation.x = -Math.PI / 2;
        distantGroup.add(fog);

        scene.add(distantGroup);
        return distantGroup;
    }
}
