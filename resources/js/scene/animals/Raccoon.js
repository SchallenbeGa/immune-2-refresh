/**
 * Raccoon Animal Model
 * Creates a stylized raccoon with premium materials and detailed features
 */
import * as THREE from 'three';


/**
 * Create a Raccoon model and add it to the scene
 * @param {THREE.Scene} scene - The Three.js scene
 * @param {Object} agents - Agent registry object
 * @param {Function} getTerrainHeight - Function to get terrain height at x,z
 * @param {Object} data - Optional position/rotation data
 * @returns {THREE.Group} The raccoon group
 */
export function createRaccoon(scene, agents, getTerrainHeight, data) {
    const group = new THREE.Group();
    let tx = 0; let tz = 3;
    if (data && data.position) { tx = data.position.x; tz = data.position.z; }

    const ty = getTerrainHeight(tx, tz);
    group.position.set(tx, ty, tz);

    if (data && data.rotation) group.rotation.set(data.rotation.x, data.rotation.y, data.rotation.z);
    else group.rotation.y = Math.PI;

    // Bold Palette
    const furColor = 0x9e9e9e;     // Solid Gray
    const darkColor = 0x333333;    // Dark Charcoal
    const blackColor = 0x111111;   // Jet Black
    const creamColor = 0xf5f5f5;   // Bright White/Cream

    // Flat Shaded Materials
    const matFur = new THREE.MeshStandardMaterial({ color: furColor, roughness: 0.9, flatShading: true });
    const matDark = new THREE.MeshStandardMaterial({ color: darkColor, roughness: 0.9, flatShading: true });
    const matBlack = new THREE.MeshStandardMaterial({ color: blackColor, roughness: 1.0, flatShading: true });
    const matCream = new THREE.MeshStandardMaterial({ color: creamColor, roughness: 0.9, flatShading: true });

    // Body Group
    const bodyGroup = new THREE.Group();
    bodyGroup.position.y = 0.8;
    group.add(bodyGroup);

    // Torso: Stout 6-sided Cylinder (Chunky Log)
    const torso = new THREE.Mesh(
        new THREE.CylinderGeometry(0.6, 0.75, 1.6, 6),
        matFur
    );
    torso.rotation.x = Math.PI / 2;
    torso.castShadow = true;
    bodyGroup.add(torso);

    // Belly Plate
    const belly = new THREE.Mesh(new THREE.CylinderGeometry(0.4, 0.55, 1.5, 6), matFur); // Slightly lighter grey maybe? keeping fur for simplified look or matCream?
    // Let's stick to simple blocking.

    // Head Group
    const headGroup = new THREE.Group();
    headGroup.position.set(0, 0.4, 0.9);
    bodyGroup.add(headGroup);

    // Head Main: Wide Icosahedron
    const head = new THREE.Mesh(new THREE.IcosahedronGeometry(0.55, 0), matFur);
    head.scale.set(1.4, 1.0, 1.0);
    head.castShadow = true;
    headGroup.add(head);

    // Mask: Two large blocky shapes
    const maskL = new THREE.Mesh(new THREE.CylinderGeometry(0.25, 0.35, 0.2, 5), matBlack);
    maskL.rotation.x = Math.PI / 2;
    maskL.rotation.z = 0.5;
    maskL.position.set(-0.35, 0.1, 0.45);
    headGroup.add(maskL);

    const maskR = new THREE.Mesh(new THREE.CylinderGeometry(0.25, 0.35, 0.2, 5), matBlack);
    maskR.rotation.x = Math.PI / 2;
    maskR.rotation.z = -0.5;
    maskR.position.set(0.35, 0.1, 0.45);
    headGroup.add(maskR);

    // Snout: Short white cone
    const snout = new THREE.Mesh(new THREE.ConeGeometry(0.15, 0.25, 5), matCream);
    snout.rotation.x = -Math.PI / 2;
    snout.position.set(0, -0.15, 0.55);
    headGroup.add(snout);

    // Nose
    const nose = new THREE.Mesh(new THREE.BoxGeometry(0.08, 0.08, 0.05), matBlack);
    nose.position.set(0, -0.15, 0.68);
    headGroup.add(nose);

    // Eyes: Simple White Blocks/Ico on the mask
    const eyeL = new THREE.Mesh(new THREE.IcosahedronGeometry(0.06, 0), matCream);
    eyeL.position.set(-0.35, 0.15, 0.56);
    headGroup.add(eyeL);

    const eyeR = new THREE.Mesh(new THREE.IcosahedronGeometry(0.06, 0), matCream);
    eyeR.position.set(0.35, 0.15, 0.56);
    headGroup.add(eyeR);

    // Ears: Large Triangles
    const earGeo = new THREE.ConeGeometry(0.15, 0.4, 4);
    const earL = new THREE.Mesh(earGeo, matFur);
    earL.position.set(-0.45, 0.55, 0.1);
    earL.rotation.z = 0.5;
    headGroup.add(earL);

    const earR = new THREE.Mesh(earGeo, matFur);
    earR.position.set(0.45, 0.55, 0.1);
    earR.rotation.z = -0.5;
    headGroup.add(earR);

    // Tail: Stacked Cones (Ringed)
    const tailGroup = new THREE.Group();
    tailGroup.position.set(0, 0.2, -0.9);
    bodyGroup.add(tailGroup);

    for (let i = 0; i < 6; i++) {
        const tMat = (i % 2 === 0) ? matDark : matFur;
        const size = 0.25 - (i * 0.03);
        const seg = new THREE.Mesh(new THREE.ConeGeometry(size, 0.4, 6), tMat);
        seg.rotation.x = -Math.PI / 2;
        seg.position.z = -i * 0.25;
        // slightly curve it
        seg.position.y = i * 0.05;
        seg.rotation.x -= i * 0.1;
        tailGroup.add(seg);
    }

    // Legs: Thick Pillars
    const createLeg = (x, z) => {
        const l = new THREE.Mesh(new THREE.CylinderGeometry(0.18, 0.15, 0.6, 5), matDark);
        l.position.set(x, -0.4, z); // relative to body center roughly
        return l;
    };

    const fl = createLeg(-0.35, 0.4); bodyGroup.add(fl);
    const fr = createLeg(0.35, 0.4); bodyGroup.add(fr);
    const bl = createLeg(-0.35, -0.5); bodyGroup.add(bl);
    const br = createLeg(0.35, -0.5); bodyGroup.add(br);
    const legs = [fl, fr, bl, br];

    // Animation
    group.userData.update = (t) => {
        // Look
        headGroup.rotation.y = Math.sin(t * 0.5) * 0.2;

        // Tail Waddle
        tailGroup.rotation.y = Math.sin(t * 3) * 0.2;

        // Breathe
        bodyGroup.scale.y = 1 + Math.sin(t * 2) * 0.02;
    };

    scene.add(group);
    if (agents['raccoon']) {
        agents['raccoon'].group = group;
        agents['raccoon'].parts = { head: headGroup, body: bodyGroup };
        agents['raccoon'].update = group.userData.update;
    }

    return group;
}
