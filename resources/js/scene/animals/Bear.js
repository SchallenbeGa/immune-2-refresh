import * as THREE from 'three';



export function createBear(scene, agents, getTerrainHeight, data = {}) {
    const root = new THREE.Group();

    const px = data.position?.x ?? -3;
    const pz = data.position?.z ?? -2;
    const py = getTerrainHeight(px, pz);

    root.position.set(px, py, pz);
    root.rotation.set(
        data.rotation?.x ?? 0,
        data.rotation?.y ?? Math.PI / 6,
        data.rotation?.z ?? 0
    );

    // BOLD PALETTE: Flat, high-contrast colors
    const furColor = new THREE.Color(0x6d4c41);
    const darkFur = new THREE.Color(0x3e2723); // Darker accent
    const lightFur = new THREE.Color(0xa1887f);

    const matFur = new THREE.MeshStandardMaterial({ color: furColor, roughness: 1.0, flatShading: true });
    const matDark = new THREE.MeshStandardMaterial({ color: darkFur, roughness: 1.0, flatShading: true });
    const matLight = new THREE.MeshStandardMaterial({ color: lightFur, roughness: 1.0, flatShading: true });

    // ==========================================
    // BODY: VISUAL WEIGHT & CHUNKY FOUNDATION
    // ==========================================
    const body = new THREE.Group();
    body.position.y = 1.2; // Low center of gravity
    root.add(body);

    // Torso: Stout 7-sided cylinder (Prime number creates interesting asymmetry)
    const torso = new THREE.Mesh(
        new THREE.CylinderGeometry(0.75, 0.95, 2.0, 7), // Reduced radius and length
        matFur
    );
    torso.rotation.z = Math.PI / 2;
    torso.rotation.y = -0.15; // Natural arch
    body.add(torso);

    // Shoulder Hump: Massive Icosahedron to emphasize power
    const hump = new THREE.Mesh(new THREE.IcosahedronGeometry(1.0, 0), matDark);
    hump.position.set(0, 0.7, 0.6);
    hump.scale.set(0.9, 0.7, 1.1); // Scaled down
    body.add(hump);

    // Rump: Solid counter-balance
    const rump = new THREE.Mesh(new THREE.IcosahedronGeometry(0.85, 0), matFur);
    rump.position.set(0, 0.1, -0.7);
    rump.scale.set(0.9, 0.9, 0.9); // Scaled down
    body.add(rump);

    // Tail: Simple stub
    const tail = new THREE.Mesh(new THREE.IcosahedronGeometry(0.25, 0), matDark);
    tail.position.set(0, 0.3, -1.25);
    body.add(tail);

    // ========================
    // HEAD: GRAPHIC SILHOUETTE
    // ========================
    const head = new THREE.Group();
    head.position.set(0, 0.7, 1.4); // Forward and dominant
    root.add(head);

    // Skull: Large faceted block
    const skull = new THREE.Mesh(new THREE.IcosahedronGeometry(0.95, 0), matFur);
    skull.scale.set(1.15, 1.0, 1.1);
    head.add(skull);

    // Snout: Minimal cylinder attached to face
    const snout = new THREE.Mesh(new THREE.CylinderGeometry(0.45, 0.55, 0.6, 6), matLight);
    snout.rotation.x = -Math.PI / 2;
    snout.position.set(0, -0.2, 0.8);
    head.add(snout);

    // Nose: Graphic black triangle (tetrahedron-ish style)
    const nose = new THREE.Mesh(new THREE.ConeGeometry(0.18, 0.2, 4), matDark);
    nose.rotation.x = -Math.PI / 2;
    nose.position.set(0, 0, 0.32);
    snout.add(nose);

    // Eyes: Large graphic points
    const eyeGeo = new THREE.IcosahedronGeometry(0.12, 0);
    const matEye = new THREE.MeshStandardMaterial({ color: 0x111111, roughness: 1.0, flatShading: true });

    [-0.35, 0.35].forEach(x => {
        const eye = new THREE.Mesh(eyeGeo, matEye);
        eye.position.set(x, 0.1, 0.75);
        head.add(eye);
    });

    // Ears: Simple prominent shapes
    [-0.6, 0.6].forEach(x => {
        const ear = new THREE.Mesh(new THREE.IcosahedronGeometry(0.28, 0), matDark);
        ear.position.set(x, 0.7, 0.1);
        ear.scale.set(0.8, 1.0, 0.4);
        ear.rotation.z = x * 0.5;
        head.add(ear);
    });

    // ========================
    // LEGS: STOUT PILLARS
    // ========================
    const legs = [];
    const legGeo = new THREE.CylinderGeometry(0.45, 0.4, 0.8, 5); // 5-sided for "manufactured" strength

    const createLeg = (x, z) => {
        const legGroup = new THREE.Group();
        legGroup.position.set(x, 0.8, z);

        const legMesh = new THREE.Mesh(legGeo, matFur);
        legMesh.position.y = -0.4;
        legGroup.add(legMesh);

        // Paw: Oversized "Boot" shape
        const paw = new THREE.Mesh(new THREE.IcosahedronGeometry(0.38, 0), matDark);
        paw.position.set(0, -0.85, 0.15);
        paw.scale.set(1.0, 0.7, 1.3);
        legGroup.add(paw);

        legGroup.userData.phase = Math.random() * Math.PI;
        legs.push(legGroup);
        root.add(legGroup);
    };

    createLeg(-0.55, 0.8);   // FL
    createLeg(0.55, 0.8);    // FR
    createLeg(-0.55, -0.8);  // BL
    createLeg(0.55, -0.8);   // BR

    // Shadow setup
    root.traverse(o => {
        if (o.isMesh) {
            o.castShadow = true;
            o.receiveShadow = true;
        }
    });

    scene.add(root);

    // ========================
    // ANIMATION & LOGIC
    // ========================
    let isSpeaking = false;

    root.userData.setSpeaking = (val) => { isSpeaking = val; };

    root.userData.update = (t) => {
        const time = t * 0.002;

        // Idle: Heavy breathing
        const breath = Math.sin(time) * 0.03;
        body.scale.setScalar(1 + breath * 0.5);
        body.position.y = 1.2 + breath;

        // Idle: Head look
        head.rotation.y = Math.sin(time * 0.3) * 0.15;
        head.rotation.z = Math.sin(time * 0.5) * 0.05;

        // "Speaking" bounce
        if (isSpeaking) {
            head.position.y = 0.7 + Math.abs(Math.sin(time * 10)) * 0.1;
            snout.scale.setScalar(1 + Math.sin(time * 15) * 0.1);
        } else {
            head.position.y = 0.7;
            snout.scale.setScalar(1);
        }

        // Slight leg shuffle
        legs.forEach((l, i) => {
            l.rotation.z = Math.sin(time + i) * 0.04;
        });
    };

    // Register with agents
    if (agents?.bear) {
        agents.bear.group = root;
        agents.bear.parts = { head, body, legs, tail };
        agents.bear.update = root.userData.update;
        agents.bear.setSpeaking = root.userData.setSpeaking;
    }

    return root;
}
