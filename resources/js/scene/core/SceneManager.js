
import * as THREE from 'three';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls';
import { EffectComposer } from 'three/examples/jsm/postprocessing/EffectComposer';
import { RenderPass } from 'three/examples/jsm/postprocessing/RenderPass';
import { UnrealBloomPass } from 'three/examples/jsm/postprocessing/UnrealBloomPass';
import { OutputPass } from 'three/examples/jsm/postprocessing/OutputPass';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { Sky } from 'three/examples/jsm/objects/Sky.js';

import { InputManager } from './InputManager.js';
import { UIManager } from '../ui/UIManager.js';
import { NetworkManager } from '../network/NetworkManager.js';
import { EntityManager } from '../managers/EntityManager.js';
import { SimulationManager } from '../managers/SimulationManager.js';

import { PlayerController } from '../../scene/PlayerController.js';
import { PlayerBot } from '../../scene/PlayerBot.js';
import { SeededRandom } from '../../scene/utils/SeededRandom.js';
import { TerrainGenerator } from '../../scene/environment/Terrain.js';
import { createParticles, updateParticles } from '../../scene/environment/index.js';
import { toggleFlashlight, createStars, updateDayCycle } from '../../scene/lighting/index.js';
import { WorldBuilder } from '../../scene/WorldBuilder.js';
import { createGrass, createFlowers, createMushrooms, createBushes, createReeds } from '../../scene/environment/Vegetation.js';
import { TerrainChunkManager } from '../../scene/environment/TerrainChunkManager.js';
import { BuildManager } from '../../scene/managers/BuildManager.js';

export class SceneManager {
    constructor(containerId) {
        this.container = document.getElementById(containerId);
        if (!this.container) return;

        this.width = this.container.clientWidth;
        this.height = this.container.clientHeight;

        // Managers
        this.ui = new UIManager(this);
        this.network = new NetworkManager(this);
        this.entityManager = new EntityManager(this);
        this.simulation = new SimulationManager(this);

        // Scene Setup
        this.setupThree();
        this.setupWorld();
        this.setupInputs();

        // Boot Network
        this.network.boot();
        this.ui.loadSceneLogs();

        this.clock = new THREE.Clock();

        // Start Loop
        this.animate = this.animate.bind(this);

        // Load Data
        this.loadWorld();

        // Initial loop start (once assets loaded)
        this.worldBuilder.loadAssets().then(() => {
            this.createEnvironment();
            // Initialize Physics
            this.entityManager.scanForCollidables();
            this.animate();
        });

        // Legacy/User API Exposure
        this.fetchFlashcard = this.simulation.fetchFlashcard.bind(this.simulation);
        this.fetchWebsites = this.simulation.fetchWebsites.bind(this.simulation);
    }

    setupThree() {
        this.scene = new THREE.Scene();
        this.scene.background = new THREE.Color(0xaaccff);
        this.scene.fog = new THREE.Fog(0xaaccff, 10, 200);

        this.camera = new THREE.PerspectiveCamera(60, this.width / this.height, 0.1, 1000);

        this.renderer = new THREE.WebGLRenderer({ antialias: true, powerPreference: "high-performance" });
        this.renderer.setSize(this.width, this.height);
        this.renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        this.renderer.shadowMap.enabled = true;
        this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
        this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        this.renderer.toneMappingExposure = 1.0;
        this.renderer.outputColorSpace = THREE.SRGBColorSpace;
        this.container.appendChild(this.renderer.domElement);

        this.controls = new OrbitControls(this.camera, this.renderer.domElement);
        this.controls.enableDamping = true;
        this.controls.dampingFactor = 0.1;
        this.controls.minDistance = 5;
        this.controls.maxDistance = 25;
        this.controls.maxPolarAngle = Math.PI / 2.1;
        this.controls.minPolarAngle = 0.2;

        this.setupPostProcessing();
        this.setupLighting();
    }

    setupWorld() {
        // RNG
        const urlParams = new URLSearchParams(window.location.search);
        let seed = urlParams.get('seed');
        if (!seed) seed = Math.floor(Math.random() * 2147483647);
        this.rng = new SeededRandom(seed);
        this.terrainGen = new TerrainGenerator(this.rng.next(), this.rng);
        this.getTerrainHeight = this.terrainGen.getTerrainHeight.bind(this.terrainGen);
        this.getTerrainSlope = this.terrainGen.getTerrainSlope.bind(this.terrainGen);

        // Player
        this.playerController = new PlayerController(this.scene, this.camera, this.renderer.domElement, this.controls);
        this.player = this.playerController.mesh;

        // Bot
        this.bot = new PlayerBot(this.playerController);

        // Env
        this.worldBuilder = new WorldBuilder(this.scene, this.terrainGen, this.rng);

        // Build Manager
        this.buildManager = new BuildManager(this);

        // Mixers
        this.mixers = []; // Animations
        this.timeOfDay = new Date().getHours();

        // Shared State
        this.conversationId = null;
        this.activeConversations = new Set();
        this.workflowId = this.container.dataset.workflowId || '3';
    }

    setupInputs() {
        this.inputManager = new InputManager(this.container, {
            onChatToggle: () => this.ui.toggleChat(),
            // onInteract: () => this.entityManager.checkInteraction(), // Needs implementation
            onInteract: () => this.checkInteraction(),
            onFlashlight: () => this.toggleFlashlight(),
            onBotToggle: () => { if (this.bot) this.bot.setEnabled(!this.bot.enabled); },
            onAutoPilotToggle: () => {
                if (this.playerController) {
                    const state = this.playerController.toggleAutoPilot();
                    const stateStr = state ? "ON" : "OFF";
                    this.ui.showTemporaryBubble(`AutoPilot: ${stateStr}`, 'player');
                    this.ui.addSceneLog('system', `AutoPilot ${stateStr}`);
                }
            },
            isChatOpen: () => {
                const overlay = document.getElementById('chat-overlay');
                return overlay && overlay.style.display === 'block';
            },
            onChatSend: (text) => this.sendChatMessage(text),
            onMouseClick: (mouse, button) => this.onMouseClick(mouse, button),
            onMaterialSelect: (index) => { if (this.buildManager) this.buildManager.setActiveMaterial(index); },
            onResize: () => this.onWindowResize()
        });

        this.ui.setupDOMListeners();
    }

    // Wrap Network calls to properly link everything
    sendChatMessage(text) {
        // Log locally
        if (text.startsWith('[EVENT]') || text.startsWith('[SYSTEM]')) {
            this.ui.addSceneLog(null, `<span style="color: #ffb74d;">[EVENT]</span> ${text.replace('[EVENT]', '').trim()}`);
        } else {
            this.ui.addSceneLog('user', text);
            if (this.entityManager.agents['bear']) {
                // Using showTemporaryBubble for self-message echo
                this.ui.showTemporaryBubble(text, 'bear'); // Map user to bear per original logic (commented out in original but kept in spirit?)
            }
        }

        // Init conversation if needed
        if (!this.conversationId) this.conversationId = Date.now();
        this.activeConversations.add(this.conversationId);

        this.network.sendMessage(text, this.workflowId, this.conversationId);
    }

    handleNewMessage(msg) {
        // Delegate to UI processing logic
        // Original logic was in scene.js handleNewMessage
        // We moved most to UIManager but some logic (hop animation) is Entity related.

        // Parse Agent
        let text = msg.text;
        text = text.replace(/\(.*?\)/g, '').trim();
        if (!text) return;

        let agentName = msg.explicitAgent;
        if (!agentName) {
            const match = text.match(/^(\[)?(Bear|Deer|Raccoon|You)(\])?(:)?\s*(.*)/i);
            if (match) {
                agentName = match[2].toLowerCase();
                text = match[5];
            } else {
                if (msg.role === 'user') agentName = 'player';
                else if (msg.role === 'tool') agentName = 'raccoon';
                else agentName = 'deer';
            }
        }

        let targetAgent = this.entityManager.agents[agentName];
        if (!targetAgent && agentName === 'deer') targetAgent = this.entityManager.agents['deer'];

        // Fallback for AI
        if (!targetAgent && agentName !== 'player') targetAgent = this.entityManager.agents['bear'];

        if (targetAgent) {
            // Use temporary bubble for one-off messages (non-streaming)
            this.ui.showTemporaryBubble(text, agentName);

            // Animation Trigger (Entity Manager)
            if (targetAgent.type !== 'gltf' && targetAgent.group) {
                const initialY = targetAgent.group.position.y;
                targetAgent.group.position.y += 0.5;
                setTimeout(() => targetAgent.group.position.y = initialY, 300);
            }
        }

        this.ui.addSceneLog(agentName, text);
    }

    setupPostProcessing() {
        this.composer = new EffectComposer(this.renderer);
        this.composer.addPass(new RenderPass(this.scene, this.camera));
        this.composer.addPass(new UnrealBloomPass(new THREE.Vector2(this.width, this.height), 0.15, 0.4, 0.9));
        this.composer.addPass(new OutputPass());
    }

    setupLighting() {
        this.sunLight = new THREE.DirectionalLight(0xffffee, 1.5);
        this.sunLight.position.set(50, 100, 20);
        this.sunLight.castShadow = true;
        this.sunLight.shadow.mapSize.width = 2048;
        this.sunLight.shadow.mapSize.height = 2048;
        this.sunLight.shadow.camera.left = -50;
        this.sunLight.shadow.camera.right = 50;
        this.sunLight.shadow.camera.top = 50;
        this.sunLight.shadow.camera.bottom = -50;
        this.scene.add(this.sunLight);

        this.moonLight = new THREE.DirectionalLight(0x6688ff, 0.4);
        this.moonLight.position.set(-50, 20, -20);
        this.moonLight.castShadow = true;
        this.scene.add(this.moonLight);

        // Moon Mesh
        const moon = new THREE.Mesh(new THREE.SphereGeometry(4, 32, 32), new THREE.MeshStandardMaterial({ color: 0xddddff, emissive: 0x8888ff, emissiveIntensity: 0.5 }));
        this.scene.add(moon);

        this.hemiLight = new THREE.HemisphereLight(0xddeeff, 0x2d4c1e, 0.6);
        this.scene.add(this.hemiLight);

        // Sky
        this.sky = new Sky();
        this.sky.scale.setScalar(450000);
        this.scene.add(this.sky);
        const uniforms = this.sky.material.uniforms;
        uniforms['turbidity'].value = 8;
        uniforms['rayleigh'].value = 2;
        uniforms['mieCoefficient'].value = 0.005;
        uniforms['mieDirectionalG'].value = 0.7;

        this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
        this.renderer.toneMappingExposure = 0.6;

        // Flashlight
        this.flashlight = new THREE.SpotLight(0xffffff, 0.0);
        this.flashlight.angle = Math.PI / 4;
        this.flashlight.penumbra = 0.2;
        this.flashlight.decay = 1;
        this.flashlight.distance = 800;
        this.flashlight.castShadow = true;
        this.camera.add(this.flashlight);
        this.flashlight.position.set(0, 0, 0);
        this.flashlight.target.position.set(0, 0, -1);
        this.camera.add(this.flashlight.target);
        this.isFlashlightOn = false;
        this.scene.add(this.camera);

        this.lighting = {
            sunLight: this.sunLight,
            moonLight: this.moonLight,
            moonMesh: moon,
            hemiLight: this.hemiLight,
            sky: this.sky
        };
    }

    toggleFlashlight() {
        this.isFlashlightOn = toggleFlashlight(this.flashlight, this.isFlashlightOn);
    }



    createEnvironment() {
        // const env = this.terrainGen.createEnvironment(this.scene, this.entityManager.walkables || []);
        // Static terrain disabled for Chunk System

        // Init Chunk Manager
        this.chunkManager = new TerrainChunkManager(this.scene, this.terrainGen, this.terrainGen.biomeManager, this.camera);
        // Force initial update
        this.chunkManager.update();

        // Add global water (Visual)
        const water = this.terrainGen.createWater(this.scene);

        this.worldBuilder.build();

        // ... (vegetation temporarily disabled or needs to be moved to chunks, leaving for now as it's static at 0,0 area)


        createGrass(this.scene, this.getTerrainHeight, this.getTerrainSlope, this.rng);
        createFlowers(this.scene, this.getTerrainHeight, this.getTerrainSlope, this.rng);
        this.mushroomCapMat = createMushrooms(this.scene, this.getTerrainHeight, this.getTerrainSlope, this.rng);
        this.particles = createParticles(this.scene);
        this.stars = createStars(this.scene);

        if (this.lighting) this.lighting.stars = this.stars;
    }

    loadWorld() {
        this.network.loadWorldData().then(data => {
            if (data.agents) data.agents.forEach(a => this.entityManager.spawnAgent(a));
            if (data.triggers) this.entityManager.triggers = data.triggers;
            if (data.objects) data.objects.forEach(o => this.entityManager.createSceneObject(o));
        });
    }

    onMouseClick(mouse, button) {
        // Handle World Building / Mining
        if (this.buildManager) {
            this.buildManager.handleInteraction(mouse, button);
        }

        this.raycaster = this.raycaster || new THREE.Raycaster();
        this.raycaster.setFromCamera(mouse, this.camera);

        const agentMeshes = [];
        // Collect groups logic
        for (const key in this.entityManager.agents) {
            const ag = this.entityManager.agents[key];
            if (ag.group) {
                ag.group.userData.agentKey = key;
                agentMeshes.push(ag.group);
            }
        }

        const intersects = this.raycaster.intersectObjects(agentMeshes, true);
        if (intersects.length > 0) {
            let hitObj = intersects[0].object;
            let agentKey = null;
            while (hitObj) {
                if (hitObj.userData && hitObj.userData.agentKey) {
                    agentKey = hitObj.userData.agentKey;
                    break;
                }
                hitObj = hitObj.parent;
            }

            if (agentKey) {
                console.log('Bound camera to', agentKey);
                // logic to follow
                this.ui.showTemporaryBubble("Camera Bound!", agentKey);
            }
        }
    }

    checkInteraction() {
        // Simple logic: check if in trigger
        if (this.currentTrigger && this.currentTrigger.workflow_id) {
            console.log("Starting workflow", this.currentTrigger.workflow_id);
            // switch workflow logic (stub for now, needs real switch if complicated)
            // In original scene.js, it switched workflowId and conversationId.
            this.workflowId = this.currentTrigger.workflow_id;
            this.conversationId = Date.now();
            this.activeConversations.add(this.conversationId);
            this.ui.addSceneLog('system', `Started Quest: ${this.currentTrigger.name}`);
        }
    }

    onWindowResize() {
        this.width = this.container.clientWidth;
        this.height = this.container.clientHeight;
        this.camera.aspect = this.width / this.height;
        this.camera.updateProjectionMatrix();
        this.renderer.setSize(this.width, this.height);
        this.composer.setSize(this.width, this.height);
    }

    animate() {
        requestAnimationFrame(this.animate);
        const delta = this.clock.getDelta();
        const time = this.clock.getElapsedTime();

        this.inputManager.mouse = this.inputManager.mouse || new THREE.Vector2(); // ensure

        this.mixers.forEach(m => m.update(delta));
        if (this.particles) updateParticles(this.particles, delta, time, this.timeOfDay, this.getTerrainHeight);

        // Day Cycle
        let timeSpeed = 0.8;
        if (this.timeOfDay > 6 && this.timeOfDay < 18) timeSpeed = 0.0033;
        this.timeOfDay += delta * timeSpeed;
        if (this.timeOfDay > 24) this.timeOfDay = 0;
        if (this.lighting) updateDayCycle(this.lighting, this.scene, this.timeOfDay, this.renderer);

        // Updates
        if (this.bot && this.bot.enabled) this.bot.update(delta);

        if (this.playerController) {
            this.playerController.update(
                delta,
                time,
                this.entityManager.walkables || [],
                this.entityManager.collidables || [],
                this.entityManager.entityManager || this.entityManager.agents, // Fix: PlayerController expects agents map
                this.getTerrainHeight
            );
        }

        if (this.buildManager) this.buildManager.update(this.camera);

        this.renderer.render(this.scene, this.camera);
        this.composer.render();

        this.checkTriggers();

        this.entityManager.updateAgents(delta);

        // Mushroom Glow
        if (this.mushroomCapMat) {
            if (this.timeOfDay > 20 || this.timeOfDay < 4) {
                this.mushroomCapMat.emissiveIntensity = 0.5 + Math.sin(time * 2.0) * 0.3;
            } else {
                this.mushroomCapMat.emissiveIntensity = 0.0;
            }
        }

        if (this.chunkManager) this.chunkManager.update();
    }

    checkTriggers() {
        if (!this.entityManager.triggers) return;
        const playerPos = this.camera.position;
        this.entityManager.triggers.forEach(trigger => {
            const dist = new THREE.Vector3(trigger.position.x, 0, trigger.position.z).distanceTo(new THREE.Vector3(playerPos.x, 0, playerPos.z));
            if (dist < trigger.radius) {
                if (!trigger.hasTriggered) {
                    this.ui.addSceneLog(null, `<span style="color: #ffeb3b;">[ZONE]</span> ${trigger.message}`);
                    this.currentTrigger = trigger;
                    trigger.hasTriggered = true;
                }
            } else {
                if (trigger.hasTriggered) {
                    trigger.hasTriggered = false;
                    if (this.currentTrigger === trigger) this.currentTrigger = null;
                }
            }
        });
    }
}
