/**
 * Structures Module
 * Handles buildings: cabin, tipi, shrine, tent, campfire
 */
import * as THREE from 'three';

/**
 * Create the Knowledge Village with all buildings
 * @param {THREE.Scene} scene - The Three.js scene
 * @param {Function} getTerrainHeight - Function to get terrain height
 * @param {Array} interactables - Array to add interactable objects to
 * @param {Array} objects - Array to track scene objects
 */
export function createKnowledgeVillage(scene, getTerrainHeight, interactables, objects) {
    const villageGroup = new THREE.Group();
    const vX = -15; const vZ = -15;

    const groundH = getTerrainHeight(vX, vZ);
    villageGroup.position.set(vX, groundH, vZ);

    // 1. Central Campfire
    createCampfire(villageGroup);

    // 2. Database Cabin - Flashcard action
    createCabin(villageGroup, 8, 0, -8, 0x5d4037, "Flashcards", null, "flashcard", getTerrainHeight, interactables);

    // 3. Backend Tipi - Chat action
    createTipi(villageGroup, -8, 0, -8, 0xff2d20, "Chat", null, "chat", getTerrainHeight, interactables);

    // 4. AI Shrine
    createShrine(villageGroup, 0, 0, 10, 0x306998, "Agent Builder", "/agents/builder/platform", getTerrainHeight, interactables);

    // 5. Frontend Tent - Websites action
    createTent(villageGroup, 10, 0, 5, 0x4fc08d, "Websites", null, "websites", getTerrainHeight, interactables);

    scene.add(villageGroup);
    objects.push(villageGroup);
}

/**
 * Create a campfire
 * @param {THREE.Group} group - Parent group to add to
 */
export function createCampfire(group) {
    const fireGroup = new THREE.Group();

    // Stones ring
    for (let i = 0; i < 8; i++) {
        const stone = new THREE.Mesh(new THREE.DodecahedronGeometry(0.4), new THREE.MeshStandardMaterial({ color: 0x888888 }));
        const angle = (i / 8) * Math.PI * 2;
        stone.position.set(Math.cos(angle) * 1.5, 0.2, Math.sin(angle) * 1.5);
        fireGroup.add(stone);
    }

    // Logs
    const logGeo = new THREE.CylinderGeometry(0.1, 0.1, 1.5);
    const logMat = new THREE.MeshStandardMaterial({ color: 0x3e2723 });
    const l1 = new THREE.Mesh(logGeo, logMat); l1.rotation.x = Math.PI / 2; l1.rotation.z = Math.PI / 4;
    const l2 = new THREE.Mesh(logGeo, logMat); l2.rotation.x = Math.PI / 2; l2.rotation.z = -Math.PI / 4;
    l1.position.y = 0.2; l2.position.y = 0.2;
    fireGroup.add(l1); fireGroup.add(l2);

    // Fire Light
    const light = new THREE.PointLight(0xff6600, 2, 10);
    light.position.y = 1.0;
    light.castShadow = true;
    fireGroup.add(light);

    // Fire mesh
    const fireMesh = new THREE.Mesh(new THREE.ConeGeometry(0.5, 1, 4), new THREE.MeshBasicMaterial({ color: 0xff4400, transparent: true, opacity: 0.8 }));
    fireMesh.position.y = 0.5;
    fireGroup.add(fireMesh);

    group.add(fireGroup);
}

/**
 * Create a log cabin
 */
export function createCabin(group, x, y, z, color, label, url, action, getTerrainHeight, interactables) {
    const cabin = new THREE.Group();
    const terrainY = getTerrainHeight(group.position.x + x, group.position.z + z) - group.position.y;
    cabin.position.set(x, terrainY, z);

    // Walls
    const walls = new THREE.Mesh(new THREE.BoxGeometry(4, 3, 4), new THREE.MeshStandardMaterial({ color: 0x4e342e }));
    walls.position.y = 1.5;
    cabin.add(walls);

    // Roof
    const roof = new THREE.Mesh(new THREE.ConeGeometry(3.5, 2, 4), new THREE.MeshStandardMaterial({ color: color }));
    roof.position.y = 4;
    roof.rotation.y = Math.PI / 4;
    cabin.add(roof);

    // Door
    const door = new THREE.Mesh(new THREE.PlaneGeometry(1, 2), new THREE.MeshStandardMaterial({ color: 0x1a1a1a }));
    door.position.set(0, 1, 2.01);
    cabin.add(door);

    // Interactive Hitbox
    const hitbox = new THREE.Mesh(new THREE.BoxGeometry(4.2, 4, 4.2), new THREE.MeshBasicMaterial({ visible: false }));
    hitbox.position.y = 2;
    hitbox.userData = { type: 'info', title: label, text: "[Click to Learn]", url: url, action: action };
    cabin.add(hitbox);
    interactables.push(hitbox);

    group.add(cabin);
}

/**
 * Create a tipi structure
 */
export function createTipi(group, x, y, z, color, label, url, action, getTerrainHeight, interactables) {
    const tipi = new THREE.Group();
    const terrainY = getTerrainHeight(group.position.x + x, group.position.z + z) - group.position.y;
    tipi.position.set(x, terrainY, z);

    // Cone structure
    const canvas = new THREE.Mesh(new THREE.ConeGeometry(2.5, 5, 8), new THREE.MeshStandardMaterial({ color: 0xd7ccc8 }));
    canvas.position.y = 2.5;
    tipi.add(canvas);

    // Poles
    const poles = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 2, 6, 8, 1, true), new THREE.MeshStandardMaterial({ color: 0x5d4037, wireframe: true }));
    poles.position.y = 2.5;
    tipi.add(poles);

    // Decor
    const decor = new THREE.Mesh(new THREE.TorusGeometry(1.5, 0.1, 4, 16), new THREE.MeshStandardMaterial({ color: color }));
    decor.position.y = 3;
    decor.rotation.x = Math.PI / 2;
    tipi.add(decor);

    // Interactive Hitbox
    const hitbox = new THREE.Mesh(new THREE.BoxGeometry(3, 5, 3), new THREE.MeshBasicMaterial({ visible: false }));
    hitbox.position.y = 2.5;
    hitbox.userData = { type: 'info', title: label, text: "[Click to Chat]", url: url, action: action };
    tipi.add(hitbox);
    interactables.push(hitbox);

    group.add(tipi);
}

/**
 * Create a shrine structure
 */
export function createShrine(group, x, y, z, color, label, url, getTerrainHeight, interactables) {
    const shrine = new THREE.Group();
    const terrainY = getTerrainHeight(group.position.x + x, group.position.z + z) - group.position.y;
    shrine.position.set(x, terrainY, z);

    // Pillars
    const pillarGeo = new THREE.CylinderGeometry(0.3, 0.3, 3);
    const pillarMat = new THREE.MeshStandardMaterial({ color: 0x757575 });

    const p1 = new THREE.Mesh(pillarGeo, pillarMat); p1.position.set(-2, 1.5, -2); shrine.add(p1);
    const p2 = new THREE.Mesh(pillarGeo, pillarMat); p2.position.set(2, 1.5, -2); shrine.add(p2);
    const p3 = new THREE.Mesh(pillarGeo, pillarMat); p3.position.set(2, 1.5, 2); shrine.add(p3);
    const p4 = new THREE.Mesh(pillarGeo, pillarMat); p4.position.set(-2, 1.5, 2); shrine.add(p4);

    // Roof slab
    const slab = new THREE.Mesh(new THREE.BoxGeometry(5, 0.5, 5), new THREE.MeshStandardMaterial({ color: 0x616161 }));
    slab.position.y = 3.25;
    shrine.add(slab);

    // Floating Crystal
    const crystal = new THREE.Mesh(new THREE.OctahedronGeometry(0.8), new THREE.MeshStandardMaterial({ color: color, emissive: color, emissiveIntensity: 0.8 }));
    crystal.position.y = 2;
    shrine.add(crystal);

    // Light
    const light = new THREE.PointLight(color, 2, 5);
    light.position.y = 2;
    shrine.add(light);

    // Interactive Hitbox
    const hitbox = new THREE.Mesh(new THREE.BoxGeometry(5, 4, 5), new THREE.MeshBasicMaterial({ visible: false }));
    hitbox.position.y = 2;
    hitbox.userData = { type: 'info', title: label, text: "[Click to Visit]", url: url };
    shrine.add(hitbox);
    interactables.push(hitbox);

    group.add(shrine);
}

/**
 * Create a tent structure
 */
export function createTent(group, x, y, z, color, label, url, action, getTerrainHeight, interactables) {
    const tent = new THREE.Group();
    const terrainY = getTerrainHeight(group.position.x + x, group.position.z + z) - group.position.y;
    tent.position.set(x, terrainY, z);

    // Prism shape
    const shape = new THREE.Shape();
    shape.moveTo(-2, 0);
    shape.lineTo(2, 0);
    shape.lineTo(0, 3);
    shape.lineTo(-2, 0);

    const extrudeSettings = { steps: 1, depth: 4, bevelEnabled: false };
    const tentGeo = new THREE.ExtrudeGeometry(shape, extrudeSettings);
    tentGeo.translate(0, 0, -2);

    const tentMesh = new THREE.Mesh(tentGeo, new THREE.MeshStandardMaterial({ color: 0xeeeeee }));
    tentMesh.castShadow = true;
    tent.add(tentMesh);

    // Front Flap
    const flap = new THREE.Mesh(new THREE.PlaneGeometry(3, 2.5), new THREE.MeshStandardMaterial({ color: color, side: THREE.DoubleSide }));
    flap.position.set(0, 1.25, 2.01);
    flap.rotation.x = -0.2;
    tent.add(flap);

    // Interactive Hitbox
    const hitbox = new THREE.Mesh(new THREE.BoxGeometry(4.2, 3.5, 4.2), new THREE.MeshBasicMaterial({ visible: false }));
    hitbox.position.y = 1.5;
    hitbox.userData = { type: 'info', title: label, text: "[Click to View]", url: url, action: action };
    tent.add(hitbox);
    interactables.push(hitbox);

    group.add(tent);
}
