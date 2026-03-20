/**
 * Atmosphere Module
 * Handles lighting, sky, stars, flashlight, and post-processing
 */
import * as THREE from 'three';
import { Sky } from 'three/examples/jsm/objects/Sky.js';
import { EffectComposer } from 'three/examples/jsm/postprocessing/EffectComposer';
import { RenderPass } from 'three/examples/jsm/postprocessing/RenderPass';
import { UnrealBloomPass } from 'three/examples/jsm/postprocessing/UnrealBloomPass';
import { OutputPass } from 'three/examples/jsm/postprocessing/OutputPass';

/**
 * Setup post-processing effects
 * @param {THREE.WebGLRenderer} renderer
 * @param {THREE.Scene} scene
 * @param {THREE.Camera} camera
 * @param {number} width
 * @param {number} height
 * @returns {EffectComposer}
 */
export function setupPostProcessing(renderer, scene, camera, width, height) {
    const composer = new EffectComposer(renderer);
    composer.addPass(new RenderPass(scene, camera));
    composer.addPass(new UnrealBloomPass(new THREE.Vector2(width, height), 0.15, 0.4, 0.9));
    composer.addPass(new OutputPass());
    return composer;
}

/**
 * Setup all lighting (sun, moon, hemisphere)
 * @param {THREE.Scene} scene
 * @param {THREE.Camera} camera
 * @param {THREE.WebGLRenderer} renderer
 * @returns {Object} Lighting references
 */
export function setupLighting(scene, camera, renderer) {
    // Sun Light
    const sunLight = new THREE.DirectionalLight(0xffffee, 1.5);
    sunLight.position.set(50, 100, 20);
    sunLight.castShadow = true;
    sunLight.shadow.mapSize.width = 2048;
    sunLight.shadow.mapSize.height = 2048;
    sunLight.shadow.camera.left = -50;
    sunLight.shadow.camera.right = 50;
    sunLight.shadow.camera.top = 50;
    sunLight.shadow.camera.bottom = -50;
    scene.add(sunLight);

    // Moon Light
    const moonLight = new THREE.DirectionalLight(0x6688ff, 0.4);
    moonLight.position.set(-50, 20, -20);
    moonLight.castShadow = true;
    scene.add(moonLight);

    // Moon Mesh
    const moonMesh = new THREE.Mesh(
        new THREE.SphereGeometry(4, 32, 32),
        new THREE.MeshStandardMaterial({ color: 0xddddff, emissive: 0x8888ff, emissiveIntensity: 0.5 })
    );
    scene.add(moonMesh);

    // Hemisphere Light
    const hemiLight = new THREE.HemisphereLight(0xddeeff, 0x2d4c1e, 0.6);
    scene.add(hemiLight);

    // Setup sky
    const sky = setupSky(scene, renderer);

    // Setup flashlight
    const flashlightData = setupFlashlight(scene, camera);

    return {
        sunLight,
        moonLight,
        moonMesh,
        hemiLight,
        sky,
        ...flashlightData
    };
}

/**
 * Setup the sky
 * @param {THREE.Scene} scene
 * @param {THREE.WebGLRenderer} renderer
 * @returns {Sky}
 */
export function setupSky(scene, renderer) {
    const sky = new Sky();
    sky.scale.setScalar(450000);
    scene.add(sky);

    const uniforms = sky.material.uniforms;
    uniforms['turbidity'].value = 8;
    uniforms['rayleigh'].value = 2;
    uniforms['mieCoefficient'].value = 0.005;
    uniforms['mieDirectionalG'].value = 0.7;

    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 0.6;

    return sky;
}

/**
 * Setup the flashlight
 * @param {THREE.Scene} scene
 * @param {THREE.Camera} camera
 * @returns {Object}
 */
export function setupFlashlight(scene, camera) {
    const flashlight = new THREE.SpotLight(0xffffff, 0.0);
    flashlight.angle = Math.PI / 4;
    flashlight.penumbra = 0.2;
    flashlight.decay = 1;
    flashlight.distance = 800;
    flashlight.castShadow = true;
    flashlight.shadow.mapSize.width = 1024;
    flashlight.shadow.mapSize.height = 1024;

    camera.add(flashlight);
    flashlight.position.set(0, 0, 0);
    flashlight.target.position.set(0, 0, -1);
    camera.add(flashlight.target);

    scene.add(camera);

    return {
        flashlight,
        isFlashlightOn: false
    };
}

/**
 * Toggle flashlight on/off
 * @param {THREE.SpotLight} flashlight
 * @param {boolean} isOn
 * @returns {boolean} New state
 */
export function toggleFlashlight(flashlight, isOn) {
    const newState = !isOn;
    flashlight.intensity = newState ? 100.0 : 0.0;

    const logs = document.getElementById('scene-logs');
    if (logs) {
        const line = document.createElement('div');
        line.innerHTML = `<span style="color: #ffff00;">[SYSTEM]</span> Flashlight ${newState ? 'On' : 'Off'}`;
        logs.appendChild(line);
        logs.scrollTop = logs.scrollHeight;
    }

    return newState;
}

/**
 * Create stars
 * @param {THREE.Scene} scene
 * @returns {THREE.Points}
 */
export function createStars(scene) {
    const count = 2000;
    const geo = new THREE.BufferGeometry();
    const positions = [];
    const sizes = [];

    for (let i = 0; i < count; i++) {
        const r = 800;
        const theta = Math.random() * Math.PI * 2;
        const phi = Math.acos((Math.random() * 2) - 1);

        const x = r * Math.sin(phi) * Math.cos(theta);
        const y = r * Math.sin(phi) * Math.sin(theta);
        const z = r * Math.cos(phi);

        positions.push(x, y, z);
        sizes.push(0.5 + Math.random() * 1.5);
    }

    geo.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geo.setAttribute('size', new THREE.Float32BufferAttribute(sizes, 1));

    const stars = new THREE.Points(geo, new THREE.PointsMaterial({
        color: 0xffffff,
        size: 2.0,
        sizeAttenuation: false,
        transparent: true,
        opacity: 0
    }));
    stars.geometry.userData = { originalSizes: sizes };

    scene.add(stars);
    return stars;
}

/**
 * Update the day/night cycle
 * @param {Object} lighting - References from setupLighting
 * @param {THREE.Scene} scene
 * @param {number} timeOfDay - Hour 0-24
 * @param {THREE.WebGLRenderer} renderer
 */
export function updateDayCycle(lighting, scene, timeOfDay, renderer) {
    const { sunLight, moonLight, moonMesh, hemiLight, sky, stars } = lighting;

    // 0 = Midnight, 6 = Dawn, 12 = Noon, 18 = Dusk, 24 = Midnight
    // Normalize time to 0-1 range for calculations
    // But we need to map it to sun elevation.
    // Noon (12) -> 90 degrees elevation (or less depending on latitude simulation)
    // Midnight (0/24) -> -90 degrees

    // Simple Linear mapping:
    // 6am (-90 deg) -> 12pm (90 deg) -> 6pm (270 deg / -90 deg) --- Wait this is wrong.
    // 6am = Horizon (0 deg)
    // 12pm = Zenith (90 deg)
    // 6pm = Horizon (180 deg)
    // Midnight = Nadir (270 deg)

    // Map time (0-24) to Angle (0-2PI)
    // We want 12:00 (Noon) to be PI/2 (90 deg)
    // We want 6:00 to be 0
    // Angle = (time - 6) * (PI / 12)
    const angle = (timeOfDay - 6) * (Math.PI / 12);
    const distance = 400;

    const sunX = 0;
    const sunY = Math.sin(angle) * distance;
    const sunZ = Math.cos(angle) * distance;

    sunLight.position.set(sunX, sunY, sunZ);

    // Update Sky Uniforms
    const uniforms = sky.material.uniforms;
    uniforms['sunPosition'].value.copy(sunLight.position);

    // Sun Color/Intensity
    // Dawn/Dusk: Orange/Red, Low Intensity
    // Noon: White, High Intensity
    // Night: Off

    if (sunY > 0) {
        // Day
        sunLight.intensity = Math.max(0, Math.sin(angle) * 1.5);
        if (stars) stars.material.opacity = 0;

        // Moon off during day (or faint)
        moonLight.intensity = 0;
        if (moonMesh) moonMesh.visible = false;

        // Hemilight follows sun
        hemiLight.color.setHSL(0.6, 0.75, 0.5 + Math.sin(angle) * 0.5);
        hemiLight.groundColor.setHSL(0.095, 0.5, 0.5 + Math.sin(angle) * 0.2);

        // Dynamic Sky Color (Sunset)
        // Adjust rayleigh for scattering
        // Noon = 2, Sunset = 4+
        const sunsetFactor = 1 - Math.abs(Math.sin(angle)); // 0 at noon, 1 at horizon
        uniforms['rayleigh'].value = 2 + (sunsetFactor * 2);
        uniforms['turbidity'].value = 8 + (sunsetFactor * 10);

        // Exposure adaptation
        renderer.toneMappingExposure = 0.5 + (Math.sin(angle) * 0.5); // Brighter at noon

        // Fog Color (Blue sky during day, Orange at sunset)
        if (scene.fog) {
            // Mix Blue (0xaaccff) and Orange (0xffaa66) based on sunsetFactor
            const dayColor = new THREE.Color(0xaaccff);
            const sunsetColor = new THREE.Color(0xffaa66);
            scene.fog.color.lerpColors(dayColor, sunsetColor, sunsetFactor);
        }

    } else {
        // Night
        sunLight.intensity = 0;

        // Moon logic
        const moonAngle = angle + Math.PI; // Opposite to sun
        const moonY = Math.sin(moonAngle) * distance;
        const moonZ = Math.cos(moonAngle) * distance;

        moonLight.position.set(0, moonY, moonZ);
        moonLight.intensity = 0.2; // Dim moon light

        if (moonMesh) {
            moonMesh.position.copy(moonLight.position);
            moonMesh.lookAt(0, 0, 0);
            moonMesh.visible = true;
        }

        if (stars) stars.material.opacity = Math.min(1, Math.abs(sunY) / 100);

        hemiLight.color.setHSL(0.6, 0.1, 0.1); // Dark Blue
        hemiLight.groundColor.setHSL(0.1, 0.1, 0.1); // Dark

        renderer.toneMappingExposure = 0.2; // Simulating eye adaptation to dark

        // Fog Night
        if (scene.fog) {
            scene.fog.color.setHex(0x050510);
        }
    }
}
