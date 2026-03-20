import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';

const loader = new GLTFLoader();
const models = {}; // Cache loaded models

// Full Asset Mapping
const ASSETS = {
    // Vegetation
    'tree': 'Tree.glb',
    'bamboo': 'Bamboo.glb',
    'bonsai': 'Bonsai.glb',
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
    'statue_3': 'Statue-NZo0rzQExF.glb',
    'statue_4': 'Statue-OoxOKtoXsO.glb',
    'statue_5': 'Statue-VerAznL5lK.glb',
    'statue_6': 'Statue-YMO2Qq75Nh.glb',
    'statue_7': 'Statue-gieXYyUTYr.glb',

    // Lighting & Small Props
    'lamp': 'Lamp.glb',
    'garden_lamp': 'Garden Lamp.glb',
    'parasol': 'Parasol.glb',
    'bird_house': 'Bird House.glb',
    'bottle': 'Bottle.glb',
    'cup': 'Cup.glb',
    'cup_tea': 'Cup Tea.glb',
    'fan': 'Fan.glb',
    'fire_place': 'Fire Place.glb',
    'grill': 'Grill.glb',
    'chiminea': 'Chiminea.glb',
    'sleepbed': 'Sleepbed.glb',

    // Pots
    'pot': 'Flower Pot.glb',
    'pot_1': 'Flower Pot-F8zLx6wGG8.glb',
    'pot_2': 'Flower Pot-FNqGPLKY0V.glb',
    'pot_3': 'Flower Pot-Kgt363WkKd.glb',
    'pot_4': 'Flower Pot-k1FsCQTgWu.glb',
    'pot_5': 'Flower Pot-oUUQhKrSUL.glb',
    'pot_6': 'Flower Pot-u0CrZnpykb.glb',
    'hanging_pot': 'Hanging Flower Pot.glb',
};

// Physics Data
const COLLISION_RADIUS = {
    // Trees & Rocks (Big)
    'tree': 0.8,
    'rock': 1.0,
    'rock_1': 0.8, 'rock_2': 0.8, 'rock_3': 0.8, 'rock_4': 0.8,

    // Structures
    'gazebo': 2.5,
    'bridge': 2.0, // Tricky, simple radius might block path? Let's keep it small or null if walkable
    'pillar': 0.5,
    'fountain': 1.5,

    // Furniture
    'bench': 0.5,
    'table': 1.0, 'table_1': 1.0, 'table_2': 1.0,
    'fire_place': 1.0,

    // Statues
    'statue': 0.6, 'statue_1': 0.6, 'statue_2': 0.6, 'statue_6': 1.0,

    // Lamps (Small but solid)
    'lamp': 0.3, 'garden_lamp': 0.2
};

const BASE_PATH = '/assets/models/decorations/';

export function loadDecorations() {
    return Promise.all(
        Object.entries(ASSETS).map(([key, filename]) => {
            return new Promise((resolve) => {
                loader.load(BASE_PATH + filename, (gltf) => {
                    gltf.scene.traverse(child => {
                        if (child.isMesh) {
                            child.castShadow = true;
                            child.receiveShadow = true;
                            if (child.material) {
                                child.material.flatShading = true;
                                child.material.roughness = 0.8; // Uniform roughness
                                child.material.needsUpdate = true;
                            }
                        }
                    });
                    models[key] = gltf.scene;
                    resolve();
                }, undefined, (err) => {
                    console.warn(`Failed decoration: ${filename}`, err);
                    resolve();
                });
            });
        })
    );
}

function spawn(type, scene, x, z, yFn, scale = 1, rotation = 0) {
    if (!models[type]) return null;
    const y = yFn(x, z);
    if (y < -0.8) return null; // No underwater decorations

    const clone = models[type].clone();
    clone.position.set(x, y, z);
    clone.scale.setScalar(scale);
    clone.rotation.y = rotation;

    // Collision Tagging
    const radius = COLLISION_RADIUS[type];
    if (radius) {
        clone.userData.isObstacle = true;
        clone.userData.radius = radius * scale;
    }

    scene.add(clone);
    return clone;
}

export function buildWorld(scene, getTerrainHeight) {
    console.log("Building Enhanced Asset World...");

    const paths = []; // List of points defining clear paths

    // 1. Central Plaza (0,0) - The Hub
    spawn('gazebo', scene, 0, 0, getTerrainHeight, 1.2, 0);
    // Flower beds around gazebo
    spawn('flower_bed_5', scene, 3.5, 3.5, getTerrainHeight, 1, Math.PI / 4);
    spawn('flower_bed_5', scene, -3.5, 3.5, getTerrainHeight, 1, -Math.PI / 4);
    spawn('flower_bed_5', scene, 3.5, -3.5, getTerrainHeight, 1, Math.PI * 0.75);
    spawn('flower_bed_5', scene, -3.5, -3.5, getTerrainHeight, 1, -Math.PI * 0.75);

    // Inner Ring
    for (let i = 0; i < 8; i++) {
        const a = (i / 8) * Math.PI * 2;
        const r = 6;
        const x = Math.cos(a) * r; const z = Math.sin(a) * r;
        if (i % 2 === 0) spawn('garden_lamp', scene, x, z, getTerrainHeight, 1.5, a);
        else spawn('statue_' + (i % 5 + 1), scene, x, z, getTerrainHeight, 0.9, a + Math.PI);
    }

    // 2. Zen Garden (Negative Z) - Bamboo & Peace
    const bridgeX = -8, bridgeZ = -15;
    spawn('bridge', scene, bridgeX, bridgeZ, getTerrainHeight, 1.2, Math.PI / 2);
    spawn('statue_6', scene, -12, -18, getTerrainHeight, 1.5, 0.5); // Large statue looking over bridge

    // Bamboo Grove
    for (let i = 0; i < 60; i++) {
        const x = -15 + (Math.random() - 0.5) * 20;
        const z = -20 + (Math.random() - 0.5) * 20;
        if (Math.abs(x - bridgeX) < 4 && Math.abs(z - bridgeZ) < 4) continue; // Clear bridge area
        spawn('bamboo', scene, x, z, getTerrainHeight, 1.2 + Math.random(), Math.random() * 6);
    }
    // Zen Details
    spawn('bench', scene, -10, -25, getTerrainHeight, 1, 0.2);
    spawn('pot_1', scene, -11.5, -25, getTerrainHeight, 1.2, 0);

    // 3. Picnic & Camp (Positive X)
    spawn('table_1', scene, 12, 5, getTerrainHeight, 1, 0);
    spawn('bench', scene, 12, 7, getTerrainHeight, 1, Math.PI);
    spawn('bench', scene, 12, 3, getTerrainHeight, 1, 0);
    spawn('parasol', scene, 12.5, 5.5, getTerrainHeight, 1, 0);
    spawn('grill', scene, 15, 5, getTerrainHeight, 1, -1.5);

    // Campfire Circle further out
    const campX = 18, campZ = 12;
    spawn('fire_place', scene, campX, campZ, getTerrainHeight, 1.5, 0);
    spawn('chair', scene, campX + 2, campZ, getTerrainHeight, 1, -1.5);
    spawn('chair', scene, campX - 2, campZ, getTerrainHeight, 1, 1.5);
    spawn('cup_tea', scene, campX + 1.5, campZ + 0.5, getTerrainHeight, 1, 0);

    // 4. Pine Forest (Outer Ring)
    // Dense trees with undergrowth
    for (let i = 0; i < 200; i++) {
        const r = 20 + Math.random() * 50;
        const a = Math.random() * Math.PI * 2;
        const x = Math.cos(a) * r;
        const z = Math.sin(a) * r;

        // Skip Zen Garden area roughly
        if (x < -5 && z < -10) continue;
        // Skip Camp area roughly
        if (x > 10 && z > 0 && z < 20) continue;

        spawn('tree', scene, x, z, getTerrainHeight, 1 + Math.random(), Math.random() * 6);

        // Undergrowth near trees
        if (Math.random() > 0.5) {
            spawn('rock_' + (Math.floor(Math.random() * 4) + 1), scene, x + 1, z + 1, getTerrainHeight, 0.5 + Math.random(), Math.random() * 6);
        }
        if (Math.random() > 0.3) {
            spawn('sedge', scene, x - 1, z, getTerrainHeight, 2, Math.random() * 6);
        }
    }

    // 5. Flower Fields (Remaining open spots)
    for (let i = 0; i < 100; i++) {
        const r = 10 + Math.random() * 30;
        const a = Math.random() * Math.PI * 2;
        const x = Math.cos(a) * r;
        const z = Math.sin(a) * r;

        // Visual checks to avoid placing inside other heavy areas would be good, 
        // but simplified random scatter works for organic feel.
        // Bias towards positive Z (Sunny field)
        if (z > 5 && x > -10 && x < 10) {
            spawn('flowers', scene, x, z, getTerrainHeight, 1.2, Math.random() * 6);
            if (Math.random() > 0.8) spawn('flower_bed_' + (Math.floor(Math.random() * 4) + 1), scene, x, z, getTerrainHeight, 1, Math.random() * 6);
        }
    }

    // 6. Path Lighting
    // Simple path from Hub to Camp
    const steps = 10;
    for (let i = 1; i < steps; i++) {
        const t = i / steps;
        const x = t * 18;
        const z = t * 12;
        if (i % 2 === 0) spawn('garden_lamp', scene, x + 1.5, z, getTerrainHeight, 1, 0);
    }
}

/**
 * Scatter small ground-level details for enhanced terrain quality.
 * Adds rocks, sedge, and flowers to create organic ground cover.
 */
export function scatterGroundDetails(scene, getTerrainHeight) {
    console.log("Scattering Ground Details for Terrain Enhancement...");

    // 1. Dense Rock Scatter (Small scale rocks across terrain)
    const rockTypes = ['rock', 'rock_1', 'rock_2', 'rock_3', 'rock_4'];
    for (let i = 0; i < 300; i++) { // Increased from 150
        const angle = Math.random() * Math.PI * 2;
        const radius = 5 + Math.random() * 60; // Spread from center outward
        const x = Math.cos(angle) * radius;
        const z = Math.sin(angle) * radius;

        // Skip zen garden and camp areas (handled by buildWorld)
        if (x < -5 && z < -10) continue;
        if (x > 10 && z > 0 && z < 20) continue;

        // Check terrain height - skip underwater
        const h = getTerrainHeight(x, z);
        if (h < -0.5) continue;

        const rockType = rockTypes[Math.floor(Math.random() * rockTypes.length)];
        const scale = 0.2 + Math.random() * 0.4; // Small rocks (0.2 - 0.6)
        spawn(rockType, scene, x, z, getTerrainHeight, scale, Math.random() * Math.PI * 2);
    }

    // 2. Path Edge Rocks (Define the winding path borders)
    for (let z = -40; z < 40; z += 3) {
        const pathWave = Math.sin(z * 0.05) * 8;

        // Left edge of path
        const leftX = pathWave - 4 - Math.random() * 2;
        if (Math.random() > 0.4) {
            const rockType = rockTypes[Math.floor(Math.random() * rockTypes.length)];
            spawn(rockType, scene, leftX, z, getTerrainHeight, 0.3 + Math.random() * 0.3, Math.random() * 6);
        }

        // Right edge of path
        const rightX = pathWave + 4 + Math.random() * 2;
        if (Math.random() > 0.4) {
            const rockType = rockTypes[Math.floor(Math.random() * rockTypes.length)];
            spawn(rockType, scene, rightX, z, getTerrainHeight, 0.3 + Math.random() * 0.3, Math.random() * 6);
        }
    }

    // 3. Ground Cover Sedge (Grass tufts)
    for (let i = 0; i < 400; i++) { // Increased from 100
        const angle = Math.random() * Math.PI * 2;
        const radius = 8 + Math.random() * 50;
        const x = Math.cos(angle) * radius;
        const z = Math.sin(angle) * radius;

        // Skip water areas
        const h = getTerrainHeight(x, z);
        if (h < 0) continue;

        // Skip path center
        const pathWave = Math.sin(z * 0.05) * 8;
        const pathDist = Math.abs(x - pathWave);
        if (pathDist < 5) continue;

        spawn('sedge', scene, x, z, getTerrainHeight, 0.8 + Math.random() * 0.5, Math.random() * 6);
    }

    // 4. Path Edge Flowers (Welcoming path borders)
    for (let z = -30; z < 30; z += 5) {
        const pathWave = Math.sin(z * 0.05) * 8;

        if (Math.random() > 0.5) {
            // Flower cluster on left
            spawn('flowers', scene, pathWave - 5 - Math.random(), z + Math.random() * 2, getTerrainHeight, 0.6 + Math.random() * 0.3, Math.random() * 6);
        }
        if (Math.random() > 0.5) {
            // Flower cluster on right
            spawn('flowers', scene, pathWave + 5 + Math.random(), z + Math.random() * 2, getTerrainHeight, 0.6 + Math.random() * 0.3, Math.random() * 6);
        }
    }

    // 5. Random Flower Patches (Open areas)
    for (let i = 0; i < 40; i++) {
        const angle = Math.random() * Math.PI * 2;
        const radius = 15 + Math.random() * 35;
        const x = Math.cos(angle) * radius;
        const z = Math.sin(angle) * radius;

        const h = getTerrainHeight(x, z);
        if (h < 0.5 || h > 4) continue; // Only on mid-height grass

        spawn('flowers', scene, x, z, getTerrainHeight, 0.5 + Math.random() * 0.4, Math.random() * 6);
    }

    console.log("Ground Details Complete.");
}

// Helpers for manual spawning if needed by Scene
export { spawn };
