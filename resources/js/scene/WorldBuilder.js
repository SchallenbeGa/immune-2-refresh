import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { createGrass, createFlowers, createMushrooms, createBushes, createReeds, createTree } from './environment/Vegetation.js';

// Asset Mapping (Same as Decorations.js but inside class or constant)
const ASSETS = {
    // Vegetation
    'tree': 'Tree.glb',
    'bamboo': 'Bamboo.glb',
    'flowers': 'Flowers.glb',
    'sedge': 'Japanese Sedge.glb',
    'flower_bed_1': 'Flower Bed-dM9hXXth1I.glb',
    'flower_bed_2': 'Flower Bed-eUCvK3Oq9z.glb',
    'flower_bed_3': 'Flower Bed-kxvm53IIIU.glb',
    'flower_bed_4': 'Flower Bed-wibWtE6p8L.glb',
    'flower_bed_5': 'Flower Bed.glb',

    // Rocks
    'rock': 'Rock.glb',
    'rock_1': 'Rock-UkxWNmiFFj.glb',
    'rock_2': 'Rock-exqqSHbNeN.glb',
    'rock_3': 'Rock-fM90QFMNtS.glb',
    'rock_4': 'Rock-p5J3xclZRY.glb',

    // Structures & Large Props
    'gazebo': 'Gazebo.glb',
    'bridge': 'Bridge.glb',
    'fountain': 'Water Fountain.glb',
    'pillar': 'Pillar.glb',
    'bench': 'Bench.glb',
    'chair': 'Chair.glb',
    'table': 'Table.glb',
    'table_1': 'Table-MuBw2WmVTU.glb',
    'table_2': 'Table-wAaFESADdd.glb',

    // Statues
    'statue': 'Statue.glb',
    'statue_1': 'Statue-0Mkdl3SJDT.glb',
    'statue_2': 'Statue-JXmywADgSk.glb',
    'statue_6': 'Statue-YMO2Qq75Nh.glb',

    // Lighting & Small Props
    'garden_lamp': 'Garden Lamp.glb',
    'parasol': 'Parasol.glb',
    'cup_tea': 'Cup Tea.glb',
    'fire_place': 'Fire Place.glb',
    'grill': 'Grill.glb',
    'pot_1': 'Flower Pot-F8zLx6wGG8.glb',
};

const COLLISION_RADIUS = {
    'tree': 0.8, 'rock': 1.0, 'rock_1': 0.8, 'rock_2': 0.8, 'rock_3': 0.8, 'rock_4': 0.8,
    'gazebo': 2.5, 'bridge': 2.0, 'fountain': 1.5,
    'bench': 0.5, 'table': 1.0, 'table_1': 1.0, 'fire_place': 1.0,
    'statue': 0.6, 'statue_6': 1.0,
    'garden_lamp': 0.3
};

const BASE_PATH = '/assets/models/decorations/';

export class WorldBuilder {
    constructor(scene, terrainGen, rng) {
        this.scene = scene;
        this.terrainGen = terrainGen;
        this.rng = rng;
        this.loader = new GLTFLoader();
        this.models = {};
        this.placedPOIs = [];
    }

    async loadAssets() {
        console.log('[WorldBuilder] Loading Assets...');
        const promises = Object.entries(ASSETS).map(([key, filename]) => {
            return new Promise((resolve) => {
                this.loader.load(BASE_PATH + filename, (gltf) => {
                    gltf.scene.traverse(child => {
                        if (child.isMesh) {
                            child.castShadow = true;
                            child.receiveShadow = true;
                            if (child.material) {
                                child.material.flatShading = true;
                                child.material.roughness = 0.8;
                                child.material.needsUpdate = true;
                            }
                        }
                    });
                    this.models[key] = gltf.scene;
                    resolve();
                }, undefined, (err) => {
                    console.warn(`[WorldBuilder] Failed to load: ${filename}`, err);
                    resolve(); // Resolve anyway to continue
                });
            });
        });
        await Promise.all(promises);
        console.log('[WorldBuilder] Assets Loaded.');
    }

    build() {
        console.log('[WorldBuilder] Building World...');
        this.placedPOIs = [];

        // 1. Central Plaza (Always at 0,0 for now as the spawn hub)
        this.placeCentralPlaza(0, 0);

        // 2. Procedural POIs
        this.placeThemeArea('ZEN_GARDEN', 1);
        this.placeThemeArea('CAMPING', 1);

        // 3. Scatter General Vegetation
        this.scatterVegetation();

        // 4. Scatter Ground Details (Rocks, grass tufts)
        this.scatterDetails();
    }

    spawn(type, x, z, scale = 1, rotation = 0) {
        if (!this.models[type]) return null;

        // Use class method for height
        const y = this.terrainGen.getTerrainHeight(x, z);
        if (y < -0.8) return null; // Underwater check

        const clone = this.models[type].clone();
        clone.position.set(x, y, z);
        clone.scale.setScalar(scale);
        clone.rotation.y = rotation;

        // Collision Tagging
        const radius = COLLISION_RADIUS[type];
        if (radius) {
            clone.userData.isObstacle = true;
            clone.userData.radius = radius * scale;
        }

        this.scene.add(clone);
        return clone;
    }

    placeCentralPlaza(cx, cz) {
        this.placedPOIs.push({ x: cx, z: cz, radius: 15 });

        // Gazebo
        this.spawn('gazebo', cx, cz, 1.2, 0);

        // Flower beds
        this.spawn('flower_bed_5', cx + 3.5, cz + 3.5, 1, Math.PI / 4);
        this.spawn('flower_bed_5', cx - 3.5, cz + 3.5, 1, -Math.PI / 4);
        this.spawn('flower_bed_5', cx + 3.5, cz - 3.5, 1, Math.PI * 0.75);
        this.spawn('flower_bed_5', cx - 3.5, cz - 3.5, 1, -Math.PI * 0.75);

        // Ring
        for (let i = 0; i < 8; i++) {
            const a = (i / 8) * Math.PI * 2;
            const r = 6;
            const x = cx + Math.cos(a) * r;
            const z = cz + Math.sin(a) * r;
            if (i % 2 === 0) this.spawn('garden_lamp', x, z, 1.5, a);
            else {
                const statueId = (i % 2 + 1); // just cycle 1 and 2
                this.spawn('statue_' + statueId, x, z, 0.9, a + Math.PI);
            }
        }
    }

    findValidLocation(minDist, maxDist, radiusCheck) {
        // Attempt N times to find a spot
        for (let i = 0; i < 20; i++) {
            const angle = this.rng.random() * Math.PI * 2;
            const dist = this.rng.range(minDist, maxDist);
            const x = Math.cos(angle) * dist;
            const z = Math.sin(angle) * dist;

            // 1. Check Terrain Height (must be Land, and relatively flat)
            const h = this.terrainGen.getTerrainHeight(x, z);
            if (h < 0.5 || h > 5) continue; // Not too low (water), not too high (mountains)

            // 2. Check Distance from other POIs
            let valid = true;
            for (const poi of this.placedPOIs) {
                const d = Math.sqrt((x - poi.x) ** 2 + (z - poi.z) ** 2);
                if (d < (radiusCheck + poi.radius)) {
                    valid = false;
                    break;
                }
            }
            if (!valid) continue;

            return { x, z, h };
        }
        return null;
    }

    checkClearance(x, z, radiusBuffer = 0) {
        for (const poi of this.placedPOIs) {
            const dist = Math.sqrt((x - poi.x) ** 2 + (z - poi.z) ** 2);
            // Check against POI radius plus buffer
            // If distance is less than the sum, we interfere
            if (dist < (poi.radius + radiusBuffer)) {
                return false;
            }
        }
        return true;
    }

    placeThemeArea(theme, count) {
        for (let c = 0; c < count; c++) {
            const loc = this.findValidLocation(20, 70, 15);
            if (!loc) {
                console.warn(`[WorldBuilder] Could not place Theme ${theme}`);
                continue;
            }

            console.log(`[WorldBuilder] Placing ${theme} at ${loc.x.toFixed(1)}, ${loc.z.toFixed(1)}`);
            this.placedPOIs.push({ x: loc.x, z: loc.z, radius: 15 });

            if (theme === 'ZEN_GARDEN') {
                this.buildZenGarden(loc.x, loc.z);
            } else if (theme === 'CAMPING') {
                this.buildCamp(loc.x, loc.z);
            }
        }
    }

    buildZenGarden(cx, cz) {
        // Bridge & Stream suggestion (visual only for now as we don't carve rivers yet)
        this.spawn('bridge', cx, cz, 1.2, this.rng.random() * Math.PI);
        this.spawn('statue_6', cx + 4, cz + 4, 1.5, 0.5);

        // Bamboo Grove
        for (let i = 0; i < 40; i++) {
            const x = cx + (this.rng.random() - 0.5) * 20;
            const z = cz + (this.rng.random() - 0.5) * 20;
            if (Math.abs(x - cx) < 3 && Math.abs(z - cz) < 3) continue; // Clear center
            this.spawn('bamboo', x, z, 1.2 + this.rng.random(), this.rng.random() * 6);
        }

        this.spawn('bench', cx - 5, cz - 5, 1, 0.2);
        this.spawn('pot_1', cx - 6.5, cz - 5, 1.2, 0);
    }

    buildCamp(cx, cz) {
        this.spawn('fire_place', cx, cz, 1.5, 0);
        this.spawn('chair', cx + 2, cz, 1, -1.5);
        this.spawn('chair', cx - 2, cz, 1, 1.5);
        this.spawn('cup_tea', cx + 1.5, cz + 0.5, 1, 0);

        this.spawn('table_1', cx + 6, cz + 2, 1, 0);
        this.spawn('parasol', cx + 6.5, cz + 2.5, 1, 0);
        this.spawn('grill', cx + 8, cz - 2, 1, -1.5);
    }

    scatterVegetation() {
        // 4. Procedural Vegetation
        // Pass bound functions for convenience
        const getHeight = (x, z) => this.terrainGen.getTerrainHeight(x, z);
        const getSlope = (x, z) => this.terrainGen.getTerrainSlope(x, z);

        createGrass(this.scene, getHeight, getSlope, this.rng);
        createFlowers(this.scene, getHeight, getSlope, this.rng);

        // New Details
        createBushes(this.scene, getHeight, getSlope, this.rng);
        createReeds(this.scene, getHeight, getSlope, this.rng);

        // Mushrooms in forests/caves
        const mushMat = createMushrooms(this.scene, getHeight, getSlope, this.rng);
        // Animate mushrooms locally if needed or store ref

        // 5. Trees (Scatter with collision checks)
        // We'll try to spawn trees, checking for POI overlaps
        const treeCount = 1500; // Dense forest
        for (let i = 0; i < treeCount; i++) {
            const x = (this.rng.random() - 0.5) * 180;
            const z = (this.rng.random() - 0.5) * 180;

            // Check POI clearance
            if (this.checkClearance(x, z, 4)) {
                // Slope check handled inside createTree now
                createTree(this.scene, getHeight, getSlope, this.rng, x, z);
            }
        }
    }

    scatterDetails() {
        const rockTypes = ['rock', 'rock_1', 'rock_2', 'rock_3', 'rock_4'];

        for (let i = 0; i < 300; i++) {
            const angle = this.rng.random() * Math.PI * 2;
            const radius = 5 + this.rng.random() * 60;
            const x = Math.cos(angle) * radius;
            const z = Math.sin(angle) * radius;

            // POI check
            let clear = true;
            for (const poi of this.placedPOIs) {
                if (Math.sqrt((x - poi.x) ** 2 + (z - poi.z) ** 2) < (poi.radius - 5)) { // Allow some overlap on edges
                    clear = false;
                    break;
                }
            }
            if (!clear) continue;

            const rockType = rockTypes[Math.floor(this.rng.random() * rockTypes.length)];
            this.spawn(rockType, x, z, 0.2 + this.rng.random() * 0.4, this.rng.random() * 6);
        }
    }
}
