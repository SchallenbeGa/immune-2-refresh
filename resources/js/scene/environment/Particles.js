/**
 * Particles Module
 * Handles dust/firefly particle system
 */
import * as THREE from 'three';

/**
 * Create the particle system
 * @param {THREE.Scene} scene - The Three.js scene
 * @returns {THREE.Points} The particle system
 */
/**
 * Create the environmental particle systems
 * @param {THREE.Scene} scene
 * @returns {Object} Dictionary of particle systems
 */
export function createParticles(scene) {
    const fireflies = createFireflies(scene);
    const leaves = createLeaves(scene);
    return { fireflies, leaves };
}

function createFireflies(scene) {
    const count = 300;
    const geo = new THREE.BufferGeometry();
    const positions = [];
    const phases = [];

    for (let i = 0; i < count; i++) {
        positions.push(
            (Math.random() - 0.5) * 80,
            Math.random() * 6,
            (Math.random() - 0.5) * 80
        );
        phases.push(Math.random() * Math.PI * 2);
    }

    geo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geo.setAttribute('phase', new THREE.Float32BufferAttribute(phases, 1));

    const mat = new THREE.PointsMaterial({
        color: 0xffffee,
        size: 0.2,
        transparent: true,
        opacity: 0.8,
        depthWrite: false,
        blending: THREE.AdditiveBlending
    });

    const points = new THREE.Points(geo, mat);
    scene.add(points);
    return points;
}

function createLeaves(scene) {
    const count = 100; // Falling leaves
    const geo = new THREE.BufferGeometry();
    const positions = [];
    const rotation = [];

    for (let i = 0; i < count; i++) {
        // Spread them wider
        positions.push(
            (Math.random() - 0.5) * 60,
            10 + Math.random() * 10, // Start high
            (Math.random() - 0.5) * 60
        );
        rotation.push(Math.random() * Math.PI, Math.random() * Math.PI, 0); // initial fake rotation
    }

    geo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geo.setAttribute('velocity', new THREE.Float32BufferAttribute(positions.map(() => 0), 1)); // Placeholder for individual speed

    // Simple orange squares/diamonds
    const mat = new THREE.PointsMaterial({
        color: 0xffa500, // Orange
        size: 0.15,
        transparent: true,
        opacity: 0.9,
    });

    const points = new THREE.Points(geo, mat);
    scene.add(points);
    return points;
}

/**
 * Update particle systems
 * @param {Object} systems - { fireflies, leaves }
 * @param {number} delta
 * @param {number} time
 * @param {number} timeOfDay
 * @param {Function} getTerrainHeight
 */
export function updateParticles(systems, delta, time, timeOfDay, getTerrainHeight) {
    if (!systems) return;

    // --- Fireflies / Dust ---
    if (systems.fireflies) {
        const p = systems.fireflies;
        const positions = p.geometry.attributes.position.array;
        const phases = p.geometry.attributes.phase.array;

        // Day/Night switch
        if (timeOfDay > 19 || timeOfDay < 5) {
            p.material.color.setHex(0xccff00); // Green/Yellow (Firefly)
            p.material.size = 0.3;
            p.material.opacity = 0.8;
        } else {
            p.material.color.setHex(0xffffff); // White (Dust)
            p.material.size = 0.1;
            p.material.opacity = 0.4;
        }

        for (let i = 0; i < positions.length / 3; i++) {
            const i3 = i * 3;
            // Float
            positions[i3 + 1] += Math.sin(time + phases[i]) * 0.01;
            positions[i3] += Math.cos(time * 0.5 + phases[i]) * 0.01;

            // Terrain Collision
            const h = getTerrainHeight(positions[i3], positions[i3 + 2]);
            if (positions[i3 + 1] < h + 0.5) positions[i3 + 1] = h + 4;
            if (positions[i3 + 1] > h + 6) positions[i3 + 1] = h + 1;
        }
        p.geometry.attributes.position.needsUpdate = true;
    }

    // --- Falling Leaves ---
    if (systems.leaves) {
        const l = systems.leaves;
        const positions = l.geometry.attributes.position.array;

        // Only show leaves during day or if illuminated? Visible always is fine.

        for (let i = 0; i < positions.length / 3; i++) {
            const i3 = i * 3;

            // Fall down
            positions[i3 + 1] -= 2.0 * delta; // Fall speed
            // Sway
            positions[i3] += Math.sin(time + i) * 1.0 * delta;
            positions[i3 + 2] += Math.cos(time + i) * 1.0 * delta;

            const h = getTerrainHeight(positions[i3], positions[i3 + 2]);
            if (positions[i3 + 1] < h) {
                // Reset to top
                positions[i3 + 1] = h + 15;
                positions[i3] = (Math.random() - 0.5) * 60;
                positions[i3 + 2] = (Math.random() - 0.5) * 60;
            }
        }
        l.geometry.attributes.position.needsUpdate = true;
    }
}
