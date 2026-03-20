/**
 * Deer Animal Model
 * Creates a stylized deer with premium materials and detailed features
 */
import * as THREE from 'three';


/**
 * Create a Deer model and add it to the scene
 * @param {THREE.Scene} scene - The Three.js scene
 * @param {Object} agents - Agent registry object
 * @param {Function} getTerrainHeight - Function to get terrain height at x,z
 * @param {Object} data - Optional position/rotation data
 * @returns {THREE.Group} The deer group
 */
export function createDeer(scene, agents, getTerrainHeight, data) {
    const group = new THREE.Group();
    let tx = 3; let tz = -2;
    if (data && data.position) { tx = data.position.x; tz = data.position.z; }

    const ty = getTerrainHeight(tx, tz);
    group.position.set(tx, ty, tz);

    if (data && data.rotation) group.rotation.set(data.rotation.x, data.rotation.y, data.rotation.z);
    else group.rotation.y = -Math.PI / 3;

    // Bold, Limited Palette
    const coatColor = 0xc98d5e;     // Warm Orange-Brown (Fox/Deer style)
    const bellyColor = 0xf2e6d6;    // Cream
    const hoofColor = 0x2d1f16;     // Dark Brown
    const antlerColor = 0xebe0d4;   // Bone

    // Flat Shaded Materials
    const matCoat = new THREE.MeshStandardMaterial({ color: coatColor, roughness: 0.8, flatShading: true });
    const matBelly = new THREE.MeshStandardMaterial({ color: bellyColor, roughness: 0.9, flatShading: true });
    const matHoof = new THREE.MeshStandardMaterial({ color: hoofColor, roughness: 0.9, flatShading: true });
    const matAntler = new THREE.MeshStandardMaterial({ color: antlerColor, roughness: 0.7, flatShading: true });
    const matBlack = new THREE.MeshStandardMaterial({ color: 0x1a1a1a, roughness: 1.0, flatShading: true });

    // Root Body Group
    const bodyGroup = new THREE.Group();
    bodyGroup.position.y = 1.3;
    group.add(bodyGroup);

    // Torso: 5-sided Cylinder (Strong, stylized, horizontal)
    const torso = new THREE.Mesh(
        new THREE.CylinderGeometry(0.35, 0.45, 1.4, 5),
        matCoat
    );
    torso.rotation.z = Math.PI / 2;
    torso.castShadow = true;
    bodyGroup.add(torso);

    // Belly Stripe (bottom half of torso via scale or separate mesh)
    // Simplified: Just a plate on the bottom
    const belly = new THREE.Mesh(new THREE.CylinderGeometry(0.25, 0.35, 1.3, 5), matBelly);
    belly.rotation.z = Math.PI / 2;
    belly.position.y = -0.15;
    belly.scale.set(0.9, 1, 0.5);
    bodyGroup.add(belly);

    // Neck: Thick and straight
    const neck = new THREE.Mesh(new THREE.CylinderGeometry(0.2, 0.3, 1.0, 5), matCoat);
    neck.position.set(0.6, 0.7, 0);
    neck.rotation.z = -Math.PI / 6;
    bodyGroup.add(neck);

    // Head: Large Icosahedron (Chunky)
    const headGroup = new THREE.Group();
    headGroup.position.set(0.9, 1.2, 0);
    bodyGroup.add(headGroup);

    const head = new THREE.Mesh(new THREE.IcosahedronGeometry(0.35, 0), matCoat);
    head.scale.set(1.2, 1.0, 1.0);
    head.castShadow = true;
    headGroup.add(head);

    // Snout: Simple Box/Prism
    const snout = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.18, 0.4, 4), matBelly); // 4-sided = Boxy
    snout.rotation.z = -Math.PI / 2;
    snout.rotation.y = Math.PI / 4; // Diamond orientation
    snout.position.set(0.45, -0.05, 0);
    headGroup.add(snout);

    // Nose
    const nose = new THREE.Mesh(new THREE.IcosahedronGeometry(0.08, 0), matBlack);
    nose.position.set(0.65, -0.05, 0);
    headGroup.add(nose);

    // Eyes: Large Black Icosahedrons
    const leftEye = new THREE.Mesh(new THREE.IcosahedronGeometry(0.09, 0), matBlack);
    leftEye.position.set(0.15, 0.1, 0.25);
    headGroup.add(leftEye);

    const rightEye = new THREE.Mesh(new THREE.IcosahedronGeometry(0.09, 0), matBlack);
    rightEye.position.set(0.15, 0.1, -0.25);
    headGroup.add(rightEye);

    // Ears: Large Angular Triangles (Cone 4-sided)
    const earGeo = new THREE.ConeGeometry(0.12, 0.5, 4);
    const leftEar = new THREE.Mesh(earGeo, matCoat);
    leftEar.position.set(-0.1, 0.3, 0.2);
    leftEar.rotation.set(0.5, 0.5, -1);
    headGroup.add(leftEar);

    const rightEar = new THREE.Mesh(earGeo, matCoat);
    rightEar.position.set(-0.1, 0.3, -0.2);
    rightEar.rotation.set(-0.5, -0.5, -1);
    headGroup.add(rightEar);

    // Antlers: Graphic, jagged branches (Boxes)
    const createAntler = (isLeft) => {
        const ag = new THREE.Group();
        const side = isLeft ? 1 : -1;
        ag.position.set(0, 0.3, 0.15 * side);
        ag.rotation.z = -0.2;
        ag.rotation.y = 0.3 * side;

        // Main Beam
        const b1 = new THREE.Mesh(new THREE.BoxGeometry(0.06, 0.6, 0.06), matAntler);
        b1.position.y = 0.3;
        b1.rotation.z = 0.2 * side;
        ag.add(b1);

        // Branch 1
        const b2 = new THREE.Mesh(new THREE.BoxGeometry(0.05, 0.4, 0.05), matAntler);
        b2.position.set(0.1 * side, 0.4, 0);
        b2.rotation.z = -0.8 * side;
        ag.add(b2);

        // Branch 2 (Top)
        const b3 = new THREE.Mesh(new THREE.BoxGeometry(0.04, 0.3, 0.04), matAntler);
        b3.position.set(-0.1 * side, 0.6, 0);
        b3.rotation.z = 0.5 * side;
        ag.add(b3);

        return ag;
    };

    headGroup.add(createAntler(true));
    headGroup.add(createAntler(false));

    // Legs: Thick Pillars
    const createLeg = (x, z) => {
        const lg = new THREE.Group();
        lg.position.set(x, 0, z);

        // Upper
        const upper = new THREE.Mesh(new THREE.CylinderGeometry(0.12, 0.1, 0.7, 5), matCoat);
        upper.position.y = -0.35;
        lg.add(upper);

        // Lower
        const lower = new THREE.Mesh(new THREE.CylinderGeometry(0.09, 0.08, 0.7, 5), matCoat);
        lower.position.y = -1.0;
        lg.add(lower);

        // Hoof
        const hoof = new THREE.Mesh(new THREE.CylinderGeometry(0.1, 0.12, 0.2, 5), matHoof);
        hoof.position.y = -1.45;
        lg.add(hoof);

        return lg;
    };

    const fl = createLeg(0.3, 0.25); bodyGroup.add(fl);
    const fr = createLeg(0.3, -0.25); bodyGroup.add(fr);
    const bl = createLeg(-0.4, 0.25); bodyGroup.add(bl);
    const br = createLeg(-0.4, -0.25); bodyGroup.add(br);

    // Tail: Simple puff
    const tail = new THREE.Mesh(new THREE.IcosahedronGeometry(0.15, 0), matBelly);
    tail.position.set(-0.4, 0.2, 0);
    tail.scale.set(1, 0.8, 1);
    bodyGroup.add(tail);

    // Animation Group
    group.userData.update = (t) => {
        // Simple Breathe
        const breathe = 1 + Math.sin(t * 2) * 0.02;
        bodyGroup.scale.set(breathe, breathe, breathe);

        // Head Look
        headGroup.rotation.y = Math.sin(t * 0.5) * 0.1;
        headGroup.rotation.z = Math.sin(t * 0.3) * 0.05;

        // Tail Wag
        tail.rotation.z = Math.sin(t * 5) * 0.2;
    };

    scene.add(group);
    if (agents['deer']) {
        agents['deer'].group = group;
        agents['deer'].parts = { head: headGroup, body: bodyGroup }; // Reduced parts list
        agents['deer'].update = group.userData.update;
    }

    return group;
}
