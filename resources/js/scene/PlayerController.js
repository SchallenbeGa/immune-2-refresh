import * as THREE from 'three';

export class PlayerController {
    constructor(scene, camera, domElement, controls) {
        this.scene = scene;
        this.camera = camera;
        this.domElement = domElement; // For Event Listeners
        this.controls = controls;

        // Physics State
        this.velocity = new THREE.Vector3();
        this.direction = new THREE.Vector3();
        this.moveForward = false;
        this.moveBackward = false;
        this.moveLeft = false;
        this.moveRight = false;
        this.canJump = false;

        // AutoPilot State
        this.isAutoPilot = false;
        this.autoTarget = new THREE.Vector3();
        this.autoTimer = 0;

        // Initialization
        this.mesh = this.createPlayerAvatar();
        this.scene.add(this.mesh);
        this.mesh.position.set(0, 2, 10);

        // Raycasting for Ground/Wall Stats
        this.raycaster = new THREE.Raycaster(new THREE.Vector3(), new THREE.Vector3(0, -1, 0), 0, 10);

        this.setupInputs();
    }

    createPlayerAvatar() {
        const group = new THREE.Group();

        // Simple Robot/Character Geo
        const bodyGeo = new THREE.BoxGeometry(1, 1.5, 0.5);
        const bodyMat = new THREE.MeshStandardMaterial({ color: 0xff4444 });
        const body = new THREE.Mesh(bodyGeo, bodyMat);
        body.position.y = 0.75;
        body.castShadow = true;
        group.add(body);

        const headGeo = new THREE.BoxGeometry(0.6, 0.6, 0.6);
        const headMat = new THREE.MeshStandardMaterial({ color: 0xeeeeee });
        const head = new THREE.Mesh(headGeo, headMat);
        head.position.y = 1.8;
        head.castShadow = true;
        group.add(head);

        // Eyes
        const eyeGeo = new THREE.BoxGeometry(0.1, 0.1, 0.1);
        const eyeMat = new THREE.MeshBasicMaterial({ color: 0x000000 });
        const leftEye = new THREE.Mesh(eyeGeo, eyeMat);
        leftEye.position.set(-0.15, 1.8, 0.3);
        group.add(leftEye);
        const rightEye = new THREE.Mesh(eyeGeo, eyeMat);
        rightEye.position.set(0.15, 1.8, 0.3);
        group.add(rightEye);

        // Arms (for animation)
        const limbGeo = new THREE.BoxGeometry(0.25, 0.8, 0.25);
        const limbMat = new THREE.MeshStandardMaterial({ color: 0xcc3333 });

        const leftArm = new THREE.Mesh(limbGeo, limbMat);
        leftArm.position.set(-0.7, 1.3, 0);
        leftArm.name = "LeftArm";
        group.add(leftArm);

        const rightArm = new THREE.Mesh(limbGeo, limbMat);
        rightArm.position.set(0.7, 1.3, 0);
        rightArm.name = "RightArm";
        group.add(rightArm);

        // Legs
        const leftLeg = new THREE.Mesh(limbGeo, limbMat);
        leftLeg.position.set(-0.3, 0.4, 0);
        leftLeg.name = "LeftLeg";
        group.add(leftLeg);

        const rightLeg = new THREE.Mesh(limbGeo, limbMat);
        rightLeg.position.set(0.3, 0.4, 0);
        rightLeg.name = "RightLeg";
        group.add(rightLeg);

        return group;
    }

    setupInputs() {
        const onKeyDown = (event) => {
            // Scene might handle 'T' for chat or 'E' for interaction globally, 
            // but we handle basic movement.
            switch (event.code) {
                case 'ArrowUp':
                case 'KeyW': this.moveForward = true; break;
                case 'ArrowLeft':
                case 'KeyA': this.moveLeft = true; break;
                case 'ArrowDown':
                case 'KeyS': this.moveBackward = true; break;
                case 'ArrowRight':
                case 'KeyD': this.moveRight = true; break;
                case 'Space':
                    if (this.canJump === true) this.velocity.y += 20; // Jump force
                    this.canJump = false;
                    break;
            }
        };

        const onKeyUp = (event) => {
            switch (event.code) {
                case 'ArrowUp':
                case 'KeyW': this.moveForward = false; break;
                case 'ArrowLeft':
                case 'KeyA': this.moveLeft = false; break;
                case 'ArrowDown':
                case 'KeyS': this.moveBackward = false; break;
                case 'ArrowRight':
                case 'KeyD': this.moveRight = false; break;
            }
        };

        document.addEventListener('keydown', onKeyDown);
        document.addEventListener('keyup', onKeyUp);

        // Cleanup? If we destroy scene, we should remove these.
        // For now, we assume scene persistence or refresh.
    }

    update(delta, time, walkables = [], collidables = [], agents = {}, getTerrainHeight = null) {
        // Physics with Raycasting from player position
        this.raycaster.ray.origin.copy(this.mesh.position.clone().add(new THREE.Vector3(0, 1, 0)));
        const intersections = this.raycaster.intersectObjects(walkables, false);
        const onObject = intersections.length > 0;

        // Friction
        const damping = Math.exp(-10.0 * delta) - 1; // Not quite right integration but matches original
        // Original: this.velocity.x -= this.velocity.x * 10.0 * delta;
        this.velocity.x -= this.velocity.x * 10.0 * delta;
        this.velocity.z -= this.velocity.z * 10.0 * delta;
        this.velocity.y -= 9.8 * 10.0 * delta; // Gravity

        // Get player forward direction (based on player rotation)
        const playerForward = new THREE.Vector3(
            -Math.sin(this.mesh.rotation.y),
            0,
            -Math.cos(this.mesh.rotation.y)
        );

        // Calculate movement - W/S moves forward/back, A/D rotates player
        this.direction.set(0, 0, 0);

        if (this.isAutoPilot) {
            this.updateAutoPilot(delta, getTerrainHeight);
        } else {
            // Manual Input
            if (this.moveForward) this.direction.add(playerForward);
            if (this.moveBackward) this.direction.sub(playerForward);
        }


        // A/D rotates the player instead of strafing
        const rotateSpeed = 3 * delta;
        if (this.moveLeft) this.mesh.rotation.y += rotateSpeed;
        if (this.moveRight) this.mesh.rotation.y -= rotateSpeed;

        this.direction.normalize();

        // Apply movement to velocity (walk speed ~1.4m/s, proportional to leg animation)
        const speed = 3.5;
        const isMoving = this.moveForward || this.moveBackward || (this.isAutoPilot && this.direction.lengthSq() > 0.001);
        const isTurning = this.moveLeft || this.moveRight;

        if (isMoving) {
            this.velocity.x = this.direction.x * speed;
            this.velocity.z = this.direction.z * speed;

            // Animate legs while moving
            this.animateWalk(time);
        } else if (isTurning) {
            // Also animate when turning in place
            this.animateWalk(time);
        } else {
            // Reset walk animation when standing still
            this.resetWalkAnimation();
        }

        // --- COLLISION DETECTION ---
        const proposedX = this.mesh.position.x + (this.velocity.x * delta);
        const proposedZ = this.mesh.position.z + (this.velocity.z * delta);
        const playerRadius = 0.5;

        let collision = false;

        // 1. Check Static Collidables
        for (const obj of collidables) {
            const dist = Math.sqrt((proposedX - obj.position.x) ** 2 + (proposedZ - obj.position.z) ** 2);
            if (dist < (playerRadius + (obj.userData.radius || 0.5))) {
                collision = true;
                this.velocity.x = 0;
                this.velocity.z = 0;
                break;
            }
        }

        // 2. Check Dynamic Agents (Animals)
        if (!collision) {
            for (const key in agents) {
                const agent = agents[key];
                if (agent.group) {
                    const dist = Math.sqrt((proposedX - agent.group.position.x) ** 2 + (proposedZ - agent.group.position.z) ** 2);
                    const r = agent.type === 'bear' ? 1.5 : 0.8;
                    if (dist < (playerRadius + r)) {
                        collision = true;
                        this.velocity.x = 0;
                        this.velocity.z = 0;
                        break;
                    }
                }
            }
        }

        // Apply movement to player
        if (!collision) {
            this.mesh.position.x += this.velocity.x * delta;
            this.mesh.position.z += this.velocity.z * delta;
        }

        // Ground Collision
        let groundHeight = 0; // Base terrain level
        if (onObject) {
            groundHeight = intersections[0].point.y;
        } else if (getTerrainHeight) {
            groundHeight = getTerrainHeight(this.mesh.position.x, this.mesh.position.z);
        }

        // Apply Gravity
        this.mesh.position.y += (this.velocity.y * delta);

        if (this.mesh.position.y < groundHeight) {
            this.velocity.y = Math.max(0, this.velocity.y);
            this.mesh.position.y = groundHeight;
            this.canJump = true;
        }

        this.updateCamera();
    }

    updateCamera() {
        if (!this.camera || !this.controls) return;

        // Update camera to follow behind player (based on player facing direction)
        const cameraDistance = 7;
        const cameraHeight = 3.5;

        // Calculate camera position behind player
        const offsetX = Math.sin(this.mesh.rotation.y) * cameraDistance;
        const offsetZ = Math.cos(this.mesh.rotation.y) * cameraDistance;

        const targetCameraPos = new THREE.Vector3(
            this.mesh.position.x + offsetX,
            this.mesh.position.y + cameraHeight,
            this.mesh.position.z + offsetZ
        );

        // Smooth camera follow
        this.camera.position.lerp(targetCameraPos, 0.08);

        // Look ahead of player (where they're heading)
        const lookAhead = 3;
        const lookTarget = new THREE.Vector3(
            this.mesh.position.x - Math.sin(this.mesh.rotation.y) * lookAhead,
            this.mesh.position.y + 1.5,
            this.mesh.position.z - Math.cos(this.mesh.rotation.y) * lookAhead
        );

        this.controls.target.lerp(lookTarget, 0.1);
        this.controls.update();
    }

    animateWalk(time) {
        const leftArm = this.mesh.getObjectByName('LeftArm');
        const rightArm = this.mesh.getObjectByName('RightArm');
        const leftLeg = this.mesh.getObjectByName('LeftLeg');
        const rightLeg = this.mesh.getObjectByName('RightLeg');

        const speed = 10;
        if (leftArm) leftArm.rotation.x = Math.sin(time * speed) * 0.5;
        if (rightArm) rightArm.rotation.x = Math.cos(time * speed) * 0.5;
        if (leftLeg) leftLeg.rotation.x = Math.cos(time * speed) * 0.5;
        if (rightLeg) rightLeg.rotation.x = Math.sin(time * speed) * 0.5;
    }

    resetWalkAnimation() {
        const leftArm = this.mesh.getObjectByName('LeftArm');
        const rightArm = this.mesh.getObjectByName('RightArm');
        const leftLeg = this.mesh.getObjectByName('LeftLeg');
        const rightLeg = this.mesh.getObjectByName('RightLeg');

        if (leftArm) leftArm.rotation.x = 0;
        if (rightArm) rightArm.rotation.x = 0;
        if (leftLeg) leftLeg.rotation.x = 0;
        if (rightLeg) rightLeg.rotation.x = 0;
    }

    toggleAutoPilot() {
        this.isAutoPilot = !this.isAutoPilot;
        this.moveForward = false;
        this.moveBackward = false;
        this.moveLeft = false;
        this.moveRight = false;
        return this.isAutoPilot;
    }

    updateAutoPilot(delta, getTerrainHeight) {
        // Simple Wander Logic
        const pos = this.mesh.position;
        const dist = pos.distanceTo(this.autoTarget);

        // Debug Log (throttle this if needed, or just let it spam for short test)
        if (Math.random() < 0.05) console.log(`[AutoPilot] Pos: ${pos.x.toFixed(2)},${pos.z.toFixed(2)} Target: ${this.autoTarget.x.toFixed(2)},${this.autoTarget.z.toFixed(2)} Dist: ${dist.toFixed(2)} Timer: ${this.autoTimer.toFixed(1)}`);

        if (dist < 2.0 || this.autoTimer <= 0) {
            console.log('[AutoPilot] Reached target or timeout, picking new target...');
            this.pickAutoTarget(getTerrainHeight);
        }

        // Timer failsafe if stuck
        this.autoTimer -= delta;

        // Move towards target
        const dir = new THREE.Vector3().subVectors(this.autoTarget, pos).normalize();
        this.direction.add(dir.multiplyScalar(0.8)); // slightly slower than sprint

        // Smooth Rotation
        const targetRot = Math.atan2(dir.x, dir.z);
        let rotDiff = targetRot - this.mesh.rotation.y;
        while (rotDiff > Math.PI) rotDiff -= Math.PI * 2;
        while (rotDiff < -Math.PI) rotDiff += Math.PI * 2;

        this.mesh.rotation.y += rotDiff * delta * 2.0;
    }

    pickAutoTarget(getTerrainHeight) {
        // Pick random point 20-50m away
        for (let i = 0; i < 10; i++) {
            const angle = Math.random() * Math.PI * 2;
            const range = 20 + Math.random() * 30;
            const tx = this.mesh.position.x + Math.sin(angle) * range;
            const tz = this.mesh.position.z + Math.cos(angle) * range;

            // Check valid terrain (avoid deep water)
            let h = 0;
            if (getTerrainHeight) h = getTerrainHeight(tx, tz);

            if (h > -0.5) {
                this.autoTarget.set(tx, h, tz);
                this.autoTimer = 15.0; // 15s to reach
                console.log(`[AutoPilot] New Target Set: ${tx.toFixed(2)}, ${h.toFixed(2)}, ${tz.toFixed(2)}`);
                return;
            }
        }
        // Fallback: just go forward
        this.autoTarget.copy(this.mesh.position).add(new THREE.Vector3(0, 0, 10));
        this.autoTimer = 5.0;
        console.log('[AutoPilot] Failed to find target, fallback forward');
    }
}
