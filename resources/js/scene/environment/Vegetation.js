/**
 * Vegetation Module
 * Handles trees, grass, flowers, and mushrooms
 */
import * as THREE from 'three';


/**
 * Create instanced grass
 * @param {THREE.Scene} scene - The Three.js scene
 * @param {Function} getTerrainHeight - Function to get terrain height
 * @param {Function} getSlope - Function to get terrain slope
 * @param {Object} rng - SeededRandom instance
 */
export function createGrass(scene, getTerrainHeight, getSlope, rng) {
    const bladeGeo = new THREE.PlaneGeometry(0.1, 0.5);
    bladeGeo.translate(0, 0.25, 0);

    const count = 60000;
    const mesh = new THREE.InstancedMesh(bladeGeo, new THREE.MeshStandardMaterial({ color: 0xffffff, vertexColors: false, side: THREE.DoubleSide, flatShading: true }), count);

    const dummy = new THREE.Object3D();
    const _color = new THREE.Color();
    const pathLength = 500;

    for (let i = 0; i < count; i++) {
        const z = 10 - (rng.random() * pathLength);
        const x = (rng.random() - 0.5) * 100;

        if (Math.abs(x) < 3.5) continue;

        const y = getTerrainHeight(x, z);
        if (y < -0.5 || y > 7.0) continue; // Avoid water and high mountains

        // Slope check for grass (can grow on moderate slopes)
        const slope = getSlope(x, z);
        if (slope > 0.8) continue;

        dummy.position.set(x, y, z);
        dummy.scale.setScalar(0.5 + rng.random() * 0.5);
        dummy.rotation.y = rng.random() * Math.PI;
        dummy.updateMatrix();
        mesh.setMatrixAt(i, dummy.matrix);

        const rnd = rng.random();
        if (rnd < 0.2) _color.setHex(0x558b2f);
        else if (rnd < 0.8) _color.setHex(0x4caf50);
        else _color.setHex(0x9ccc65);

        _color.offsetHSL(0, 0, (rng.random() - 0.5) * 0.1);
        mesh.setColorAt(i, _color);
    }

    mesh.instanceMatrix.needsUpdate = true;
    if (mesh.instanceColor) mesh.instanceColor.needsUpdate = true;

    mesh.receiveShadow = true;
    scene.add(mesh);
}

/**
 * Create flower instances
 * @param {THREE.Scene} scene - The Three.js scene
 * @param {Function} getTerrainHeight - Function to get terrain height
 * @param {Function} getSlope - Function to get terrain slope
 * @param {Object} rng - SeededRandom instance
 */
export function createFlowers(scene, getTerrainHeight, getSlope, rng) {
    const flowerGeo = new THREE.PlaneGeometry(0.3, 0.3);
    flowerGeo.translate(0, 0.15, 0);

    const materials = [
        new THREE.MeshStandardMaterial({ color: 0xffeb3b, side: THREE.DoubleSide, flatShading: true }),
        new THREE.MeshStandardMaterial({ color: 0xe91e63, side: THREE.DoubleSide, flatShading: true }),
        new THREE.MeshStandardMaterial({ color: 0x2196f3, side: THREE.DoubleSide, flatShading: true }),
        new THREE.MeshStandardMaterial({ color: 0xff5722, side: THREE.DoubleSide, flatShading: true })
    ];

    const count = 2000;

    materials.forEach(mat => {
        const mesh = new THREE.InstancedMesh(flowerGeo, mat, count / materials.length);
        const dummy = new THREE.Object3D();

        for (let i = 0; i < count / materials.length; i++) {
            const z = 10 - (rng.random() * 500); // 10 to -490
            const x = (rng.random() - 0.5) * 100;

            if (Math.abs(x) < 4) continue;

            const y = getTerrainHeight(x, z);
            if (y < 0.5 || y > 6.0) continue; // Only on nice grassy fields

            // Flowers need flat ground
            if (getSlope(x, z) > 0.4) continue;

            dummy.position.set(x, y, z);
            dummy.rotation.y = rng.random() * Math.PI;
            dummy.rotation.x = (rng.random() - 0.5) * 0.5;
            dummy.scale.setScalar(0.8 + rng.random() * 0.5);
            dummy.updateMatrix();
            mesh.setMatrixAt(i, dummy.matrix);
        }
        mesh.receiveShadow = true;
        scene.add(mesh);
    });
}

/**
 * Create mushroom instances
 * @param {THREE.Scene} scene - The Three.js scene
 * @param {Function} getTerrainHeight - Function to get terrain height
 * @param {Function} getSlope - Function to get terrain slope
 * @param {Object} rng - SeededRandom instance
 * @returns {THREE.MeshStandardMaterial} The mushroom cap material (for animation)
 */
export function createMushrooms(scene, getTerrainHeight, getSlope, rng) {
    const stemGeo = new THREE.CylinderGeometry(0.05, 0.07, 0.2);
    stemGeo.translate(0, 0.1, 0);
    const capGeo = new THREE.ConeGeometry(0.2, 0.15, 8);
    capGeo.translate(0, 0.25, 0);

    const count = 500;

    const stemMesh = new THREE.InstancedMesh(stemGeo, new THREE.MeshStandardMaterial({ color: 0xeeeeee, flatShading: true }), count);
    const mushroomCapMat = new THREE.MeshStandardMaterial({
        color: 0xd32f2f,
        emissive: 0xff0000,
        emissiveIntensity: 0.0,
        flatShading: true
    });
    const capMesh = new THREE.InstancedMesh(capGeo, mushroomCapMat, count);

    const dummy = new THREE.Object3D();

    for (let i = 0; i < count; i++) {
        const z = 10 - (rng.random() * 500);
        const x = (rng.random() - 0.5) * 100;

        if (Math.abs(x) < 4) continue;

        const y = getTerrainHeight(x, z);
        if (y < 0.2 || y > 5.0) continue; // Lower elevation preference

        // Mushrooms on relatively flat ground
        if (getSlope(x, z) > 0.5) continue;

        dummy.position.set(x, y, z);
        dummy.rotation.y = rng.random() * Math.PI;
        dummy.rotation.z = (rng.random() - 0.5) * 0.5;
        const s = 0.5 + rng.random() * 0.5;
        dummy.scale.set(s, s, s);

        dummy.updateMatrix();
        stemMesh.setMatrixAt(i, dummy.matrix);
        capMesh.setMatrixAt(i, dummy.matrix);
    }

    scene.add(stemMesh);
    scene.add(capMesh);

    return mushroomCapMat;
}

/**
 * Create a tree at the given position
 * @param {THREE.Scene} scene - The Three.js scene
 * @param {Function} getTerrainHeight - Function to get terrain height
 * @param {Function} getSlope - Function to get terrain slope
 * @param {Object} rng - SeededRandom instance
 * @param {number} x - X position
 * @param {number} z - Z position
 * @param {number|null} scale - Optional scale override
 */
export function createTree(scene, getTerrainHeight, getSlope, rng, x, z, scale = null) {
    const group = new THREE.Group();
    const y = getTerrainHeight(x, z);
    if (y < 0.0 || y > 7.5) return; // Avoid water and peaks

    // Trees don't grow on steep cliffs
    if (getSlope(x, z) > 0.6) return;

    group.position.set(x, y, z);

    // Trunk
    const trunkGeo = new THREE.CylinderGeometry(0.4, 0.6, 4.5, 6);
    trunkGeo.translate(0, 2.25, 0);
    const trunkMat = new THREE.MeshStandardMaterial({ color: 0x5d4037, flatShading: true });
    const trunk = new THREE.Mesh(trunkGeo, trunkMat);
    trunk.castShadow = true;
    group.add(trunk);

    // Foliage Color Variation
    const hue = 0.3 + (rng.random() - 0.5) * 0.05;
    const sat = 0.5 + rng.random() * 0.2;
    const lig = 0.2 + rng.random() * 0.2;
    const color = new THREE.Color().setHSL(hue, sat, lig);
    const foliageMat = new THREE.MeshStandardMaterial({ color: color, flatShading: true });

    // Main Top
    const top = new THREE.Mesh(new THREE.DodecahedronGeometry(2.5), foliageMat);
    top.position.y = 5.0;
    top.castShadow = true;
    group.add(top);

    // Sub-sections with branches
    const addLimb = (px, py, pz, size) => {
        const branch = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.15, 1.5, 5), trunkMat);
        const subPos = new THREE.Vector3(px, py, pz);
        const center = new THREE.Vector3(0, py - 0.5, 0);
        const dir = new THREE.Vector3().subVectors(subPos, center).normalize();

        branch.position.copy(center.clone().add(dir.multiplyScalar(0.8)));
        branch.lookAt(subPos);
        branch.rotateX(Math.PI / 2);
        group.add(branch);

        const leaf = new THREE.Mesh(new THREE.DodecahedronGeometry(size), foliageMat);
        leaf.position.set(px, py, pz);
        leaf.castShadow = true;
        group.add(leaf);
    };

    addLimb(1.8, 4.0, 0, 1.8);
    addLimb(-1.5, 4.2, 1.0, 1.9);
    addLimb(-0.5, 3.8, -1.5, 1.6);
    addLimb(0.8, 3.5, 1.5, 1.5);

    const s = 0.8 + rng.random() * 0.6;
    if (scale) group.scale.setScalar(scale);
    else group.scale.set(s, s, s);

    group.rotation.y = rng.random() * Math.PI;
    scene.add(group);
}

/**
 * Create bushes
 * @param {THREE.Scene} scene
 * @param {Function} getTerrainHeight
 * @param {Function} getSlope
 * @param {Object} rng
 */
export function createBushes(scene, getTerrainHeight, getSlope, rng) {
    const geo = new THREE.IcosahedronGeometry(0.3, 0);
    const mat = new THREE.MeshStandardMaterial({ color: 0x33691e, flatShading: true });

    const count = 1000;
    const mesh = new THREE.InstancedMesh(geo, mat, count);
    const dummy = new THREE.Object3D();

    for (let i = 0; i < count; i++) {
        const z = 10 - (rng.random() * 500);
        const x = (rng.random() - 0.5) * 100;

        if (Math.abs(x) < 4) continue;

        const y = getTerrainHeight(x, z);
        if (y < 0.5 || y > 5.0) continue; // Grasslands

        dummy.position.set(x, y + 0.2, z);
        const s = 1.0 + rng.random();
        dummy.scale.set(s, s * 0.8, s);
        dummy.rotation.set(rng.random() * Math.PI, rng.random() * Math.PI, rng.random() * Math.PI);

        dummy.updateMatrix();
        mesh.setMatrixAt(i, dummy.matrix);
    }

    mesh.receiveShadow = true;
    scene.add(mesh);
}

/**
 * Create reeds near water
 * @param {THREE.Scene} scene
 * @param {Function} getTerrainHeight
 * @param {Function} getSlope
 * @param {Object} rng
 */
export function createReeds(scene, getTerrainHeight, getSlope, rng) {
    const geo = new THREE.CylinderGeometry(0.02, 0.04, 0.8, 4);
    geo.translate(0, 0.4, 0);
    const mat = new THREE.MeshStandardMaterial({ color: 0x8d6e63, flatShading: true });

    const count = 4000;
    const mesh = new THREE.InstancedMesh(geo, mat, count);
    const dummy = new THREE.Object3D();

    for (let i = 0; i < count; i++) {
        const z = 10 - (rng.random() * 500);
        const x = (rng.random() - 0.5) * 200; // Wider spread to find water edges

        const y = getTerrainHeight(x, z);
        // Reeds grow in shallow water and banks
        if (y < -0.8 || y > 0.2) continue;

        dummy.position.set(x, y, z);
        dummy.scale.setScalar(0.7 + rng.random() * 0.6);
        dummy.rotation.y = rng.random() * Math.PI;
        dummy.rotation.z = (rng.random() - 0.5) * 0.2;

        dummy.updateMatrix();
        mesh.setMatrixAt(i, dummy.matrix);
    }

    mesh.receiveShadow = true;
    scene.add(mesh);
}
