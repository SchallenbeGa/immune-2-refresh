
import * as THREE from 'three';
import { createBear, createRaccoon, createDeer } from '../animals/index.js';

export class EntityManager {
    constructor(game) {
        this.game = game;
        this.agents = {};
        this.triggers = [];
        this.objects = [];
        this.collidables = [];
        this.walkables = [];
        this.interactables = [];
        this.techWorkers = []; // If used
    }

    scanForCollidables() {
        this.collidables = [];
        this.game.scene.traverse(child => {
            if (child.userData && child.userData.isObstacle) {
                // Determine radius if not set (fallback)
                if (!child.userData.radius) child.userData.radius = 1.0;
                this.collidables.push(child);
            }
        });
        console.log(`[Scene] Physics initialized with ${this.collidables.length} solid objects.`);
    }

    spawnAgent(data) {
        // Initializes Autonomous Behavior State
        // State: 'idle' | 'wander' | 'visiting' | 'talking'
        const config = data.config || {};
        const dna = config.dna || { speed: 1.0, sociability: 0.5, size: 1.0, aggression: 0.3 };
        const stats = config.stats || { energy: 100, hunger: 0, social: 50, age: 0 };
        const agentState = config.state || { current_action: 'idle', target_id: null };

        this.agents[data.type] = {
            group: null, // Will be set by createFunction
            id: data.id, // DB ID for updates
            type: data.type,
            state: agentState.current_action || 'idle',
            targetPos: new THREE.Vector3(),
            waitTimer: Math.random() * 5.0, // Random start wait
            moveSpeed: 2.0 * dna.speed, // Use DNA speed
            socialCooldown: 0,
            animTimer: Math.random() * 100, // Avoid sync
            // Store persisted data
            dna: dna,
            stats: stats,
            config: config,
            // Simulation Data
            memory: [],
            distanceTraveled: 0
        };

        const terrainHeightFn = this.game.getTerrainHeight.bind(this.game);

        if (data.type === 'bear') createBear(this.game.scene, this.agents, terrainHeightFn, data);
        else if (data.type === 'deer') createDeer(this.game.scene, this.agents, terrainHeightFn, data);
        else if (data.type === 'raccoon') createRaccoon(this.game.scene, this.agents, terrainHeightFn, data);

        // Apply DNA size to the group (after creation)
        const agent = this.agents[data.type];
        if (agent.group) {
            const sizeScale = dna.size || 1.0;
            agent.group.scale.multiplyScalar(sizeScale);

            // Create initial stat bar
            this.createStatBarSprite(agent);
        }
    }

    updateAgents(delta) {
        if (!this.agents) return;

        const playerPos = this.game.camera.position;

        // Loop through all agents and run behavior FSM
        for (const [name, agent] of Object.entries(this.agents)) {
            if (!agent.group) continue;

            // LOD Check
            const dist = agent.group.position.distanceTo(playerPos);

            // Level 1: Active
            if (dist < 60) {
                this.updateAgentBehavior(agent, delta, true);
            }
            // Level 2: Background (Simulate movement but no Anim logic/heavy math)
            else if (dist < 120) {
                this.updateAgentBehavior(agent, delta, false);
            }
            // Level 3: Dormant (Do nothing)
        }

        // Social Check (Only for close agents)
        this.checkSocialProximity();

        // Update Tech Workers if any
        if (this.techWorkers.length > 0) {
            this.updateTechWorkers(delta);
        }
    }

    updateAgentBehavior(agent, delta, fullUpdate = true) {
        if (agent.state === 'idle') {
            agent.waitTimer -= delta;

            // Random tiny rotation while idle (looking around) - ONLY Full Update
            if (fullUpdate && Math.random() < 0.02) {
                const targetRotY = agent.group.rotation.y + (Math.random() - 0.5);
                agent.group.rotation.y += (targetRotY - agent.group.rotation.y) * delta * 2;
            }

            if (agent.waitTimer <= 0) {
                this.transitionToWander(agent);
            }

        } else if (agent.state === 'wander') {
            const currentPos = agent.group.position;
            const target = agent.targetPos;
            const dist = currentPos.distanceTo(target);

            if (dist < 0.5) {
                this.transitionToIdle(agent);
            } else {
                const direction = new THREE.Vector3().subVectors(target, currentPos).normalize();

                if (fullUpdate) {
                    // Rotate smoothly towards target
                    const targetRotation = Math.atan2(direction.x, direction.z);
                    let rotDiff = targetRotation - agent.group.rotation.y;
                    while (rotDiff > Math.PI) rotDiff -= Math.PI * 2;
                    while (rotDiff < -Math.PI) rotDiff += Math.PI * 2;
                    agent.group.rotation.y += rotDiff * delta * 5.0;
                } else {
                    // Snap rotation in background
                    agent.group.lookAt(target);
                }

                // Move forward
                const moveVec = direction.clone().multiplyScalar(1.5 * delta);
                agent.group.position.add(moveVec);

                // Snap to terrain
                const h = this.game.getTerrainHeight(agent.group.position.x, agent.group.position.z);
                agent.group.position.y = h;
            }
        }

        // Cooldown tick
        if (agent.socialCooldown > 0) agent.socialCooldown -= delta;

        // Procedural Animation - ONLY Full Update
        if (fullUpdate) {
            this.animateBodyParts(agent, delta);
        }
    }

    transitionToIdle(agent) {
        agent.state = 'idle';
        agent.waitTimer = 2.0 + Math.random() * 4.0;
    }

    transitionToWander(agent) {
        agent.state = 'wander';
        // Random point within 20 units of 0,0
        const r = 20;
        const tx = (Math.random() - 0.5) * 2 * r;
        const tz = (Math.random() - 0.5) * 2 * r;
        const ty = this.game.getTerrainHeight(tx, tz);

        agent.targetPos.set(tx, ty, tz);
        // Ensure they don't walk into the ocean (Z > 10 is water start in current map)
        if (agent.targetPos.z > 10) agent.targetPos.z = 8;
    }

    animateBodyParts(agent, delta) {
        if (!agent.parts) return;

        const { head, legs, body } = agent.parts;
        const isMoving = agent.state === 'wander';
        const speed = isMoving ? 10.0 : 2.0;

        agent.animTimer += delta * speed;
        const t = agent.animTimer;

        // 1. Leg Walk Cycle
        if (legs && legs.length === 4) {
            // Standard Quadruped Trot: Diagonals paired
            // FL(0) + BR(3) vs FR(1) + BL(2)
            const amp = isMoving ? 0.5 : 0.05; // Large walk, tiny idle shuffle

            legs[0].rotation.x = Math.sin(t) * amp;
            legs[3].rotation.x = Math.sin(t) * amp;

            legs[1].rotation.x = Math.sin(t + Math.PI) * amp;
            legs[2].rotation.x = Math.sin(t + Math.PI) * amp;
        }

        // 2. Body Bob / Breathing
        if (body) {
            // Determine base height based on agent type
            let baseH = 0;
            let bobAmp = isMoving ? 0.08 : 0.02; // Bobs up and down

            if (agent.type === 'bear') baseH = 1.4;
            else if (agent.type === 'raccoon') baseH = 0.6;
            else if (agent.type === 'deer') baseH = 1.6;

            // Bob Y
            body.position.y = baseH + Math.sin(t * 2) * bobAmp;

            // Rock Z (Forward/Back tilt)
            body.rotation.x = Math.cos(t) * (isMoving ? 0.05 : 0.01);

            // Head Independent Motion
            if (head) {
                // Counter-bob for stabilization
                // If body tilts down, head tilts up to stay level
                head.rotation.x = -body.rotation.x * 0.8;

                // Idle looking around
                if (!isMoving) {
                    head.rotation.y = Math.sin(t * 0.3) * 0.1;
                }
            }
        }
    }

    checkSocialProximity() {
        // Simple pairwise check
        const agentKeys = Object.keys(this.agents);
        for (let i = 0; i < agentKeys.length; i++) {
            for (let j = i + 1; j < agentKeys.length; j++) {
                const a1 = this.agents[agentKeys[i]];
                const a2 = this.agents[agentKeys[j]];

                if (a1.state === 'talking' || a2.state === 'talking') continue;
                if (a1.socialCooldown > 0 || a2.socialCooldown > 0) continue;

                // Don't trigger social events if a conversation is already active (avoids "No slave" errors)
                if (this.game.activeConversations.size > 0) continue;

                if (a1.group && a2.group) {
                    const dist = a1.group.position.distanceTo(a2.group.position);
                    if (dist < 3.0) {
                        // Trigger Social Event
                        this.startSocialInteraction(a1, a2);
                    }
                }
            }
        }
    }

    startSocialInteraction(a1, a2) {
        a1.state = 'idle'; // Stop moving
        a2.state = 'idle';

        a1.socialCooldown = 20.0; // Don't talk again for 20s
        a2.socialCooldown = 20.0;

        // Face each other
        a1.group.lookAt(a2.group.position);
        a2.group.lookAt(a1.group.position);

        // Record Memory
        const loc = a1.group.position;
        const memory1 = { who: a2.type, when: Date.now(), where: { x: loc.x, z: loc.z } };
        const memory2 = { who: a1.type, when: Date.now(), where: { x: loc.x, z: loc.z } };

        a1.memory.push(memory1);
        a2.memory.push(memory2);

        // Notify Game / Sim
        if (this.game.simulationManager) {
            const msg = `${a1.type} met ${a2.type} at ${Math.round(loc.x)}, ${Math.round(loc.z)}`;
            this.game.simulationManager.logEvent('SOCIAL', msg);
        }
    }

    createStatBarSprite(agent) {
        if (!agent.group) return;

        // Remove old stat bar if exists
        if (agent.statBarSprite) {
            agent.group.remove(agent.statBarSprite);
            agent.statBarSprite.material.map.dispose();
            agent.statBarSprite.material.dispose();
        }

        const stats = agent.stats || { energy: 100, hunger: 0, social: 50 };

        // Create canvas for stat bars
        const canvas = document.createElement('canvas');
        canvas.width = 128;
        canvas.height = 48;
        const ctx = canvas.getContext('2d');

        // Background
        ctx.fillStyle = 'rgba(0, 0, 0, 0.6)';
        ctx.roundRect(0, 0, 128, 48, 6);
        ctx.fill();

        // Energy Bar (Green)
        const energyWidth = (stats.energy / 100) * 110;
        ctx.fillStyle = '#4caf50';
        ctx.fillRect(9, 6, energyWidth, 10);
        ctx.strokeStyle = '#2e7d32';
        ctx.lineWidth = 1;
        ctx.strokeRect(9, 6, 110, 10);

        // Hunger Bar (Red) - Inverted: high hunger is bad
        const hungerWidth = (stats.hunger / 100) * 110;
        ctx.fillStyle = '#f44336';
        ctx.fillRect(9, 19, hungerWidth, 10);
        ctx.strokeStyle = '#c62828';
        ctx.strokeRect(9, 19, 110, 10);

        // Social Bar (Blue)
        const socialWidth = (stats.social / 100) * 110;
        ctx.fillStyle = '#2196f3';
        ctx.fillRect(9, 32, socialWidth, 10);
        ctx.strokeStyle = '#1565c0';
        ctx.strokeRect(9, 32, 110, 10);

        // Create sprite
        const texture = new THREE.CanvasTexture(canvas);
        const spriteMat = new THREE.SpriteMaterial({
            map: texture,
            transparent: true,
            depthTest: false,
            depthWrite: false
        });
        const sprite = new THREE.Sprite(spriteMat);
        sprite.scale.set(1.5, 0.6, 1);
        sprite.position.set(0, 3.5, 0); // Above head

        agent.group.add(sprite);
        agent.statBarSprite = sprite;
    }

    updateTechWorkers(delta) {
        this.techWorkers.forEach(worker => {
            worker.timer += delta;

            if (worker.type === 'archivist') {
                worker.group.position.x = 2 + Math.sin(worker.timer) * 1.5;
                if (Math.sin(worker.timer) > 0.8) {
                    worker.group.children[1].rotation.x = 0.5;
                } else {
                    worker.group.children[1].rotation.x = 0;
                }
            }
            else if (worker.type === 'dispatcher') {
                worker.group.position.z = 3 + Math.cos(worker.timer * 2) * 2;
                worker.group.rotation.y = Math.sin(worker.timer * 2) * 0.5;
            }
            else if (worker.type === 'thinker') {
                worker.group.position.x = Math.cos(worker.timer) * 1.5;
                worker.group.position.z = 2.5 + Math.sin(worker.timer) * 1.5;
                worker.group.lookAt(new THREE.Vector3(0, 1, 2.5));
            }
        });
    }

    createSceneObject(data) {
        if (data.type === 'tree') {
            this.game.worldBuilder.spawn('tree', data.position.x, data.position.z, data.scale);
        } else if (data.type === 'rock') {
            // checkRock(data);
        } else if (data.type === 'sign') {
            this.createSign(data);
        }
    }

    createSign(data) {
        const group = new THREE.Group();
        group.position.set(data.position.x, data.position.y, data.position.z);
        if (data.rotation) group.rotation.set(data.rotation.x, data.rotation.y, data.rotation.z);

        // Post
        const post = new THREE.Mesh(new THREE.BoxGeometry(0.2, 2, 0.2), new THREE.MeshStandardMaterial({ color: 0x5d4037 }));
        post.position.y = 1;
        group.add(post);

        // Board
        const board = new THREE.Mesh(new THREE.BoxGeometry(1.5, 0.5, 0.1), new THREE.MeshStandardMaterial({ color: 0xD7CCC8 }));
        board.position.y = 1.8;
        group.add(board);

        this.game.scene.add(group);
        this.objects.push(group);
    }
}
