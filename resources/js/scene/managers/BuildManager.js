import * as THREE from 'three';

export class BuildManager {
    constructor(game) {
        this.game = game;
        this.scene = game.scene;
        this.entityManager = game.entityManager;
        this.ui = game.ui;

        this.materials = [
            new THREE.MeshStandardMaterial({ color: 0x8b5a2b, roughness: 0.9, flatShading: true }), // 1. Dirt
            new THREE.MeshStandardMaterial({ color: 0x808080, roughness: 0.8, flatShading: true }), // 2. Stone
            new THREE.MeshStandardMaterial({ color: 0x5C4033, roughness: 0.9, flatShading: true }), // 3. Wood
            new THREE.MeshStandardMaterial({ color: 0x228B22, roughness: 1.0, flatShading: true })  // 4. Leaves
        ];

        this.activeMaterialIndex = 0;

        // Raycaster for hit detection
        this.raycaster = new THREE.Raycaster();

        // Setup Targeting Wireframe
        const wireGeo = new THREE.BoxGeometry(1.01, 1.01, 1.01); // Slightly larger than a standard block
        const wireMat = new THREE.LineBasicMaterial({ color: 0xffffff, linewidth: 2, transparent: true, opacity: 0.5 });
        this.targetWireframe = new THREE.LineSegments(new THREE.EdgesGeometry(wireGeo), wireMat);
        this.targetWireframe.visible = false;
        this.scene.add(this.targetWireframe);
    }

    setActiveMaterial(index) {
        if (index >= 0 && index < this.materials.length) {
            this.activeMaterialIndex = index;

            // Update UI Hotbar
            const slots = document.querySelectorAll('.hotbar-slot');
            slots.forEach((slot, i) => {
                if (i === index) slot.classList.add('border-white', 'border-2');
                else slot.classList.remove('border-white', 'border-2');
            });
        }
    }

    handleInteraction(mouse, button) {
        this.raycaster.setFromCamera(mouse, this.game.camera);

        // Define what we can interact with
        const interactables = [
            ...(this.entityManager.collidables || []),
            ...(this.entityManager.walkables || [])
        ];

        const intersects = this.raycaster.intersectObjects(interactables, true);

        if (intersects.length > 0) {
            const hit = intersects[0];

            // Left Click (0): Mine / Dig
            if (button === 0) {
                this.mine(hit);
            }
            // Right Click (2): Build
            else if (button === 2) {
                this.build(hit);
            }
        }
    }

    update(camera) {
        // Continuous raycast from screen center for the target wireframe
        this.raycaster.setFromCamera(new THREE.Vector2(0, 0), camera);

        const interactables = [
            ...(this.entityManager.collidables || []),
            ...(this.entityManager.walkables || [])
        ];

        const intersects = this.raycaster.intersectObjects(interactables, true);

        if (intersects.length > 0) {
            const hit = intersects[0];
            const obj = hit.object;

            if (this.entityManager.walkables.includes(obj) && !obj.userData.isPlacedBlock) {
                // Hovering Ground -> Show where a block *would* be placed
                const normal = hit.face ? hit.face.normal.clone() : new THREE.Vector3(0, 1, 0);
                if (hit.face) {
                    const normalMatrix = new THREE.Matrix3().getNormalMatrix(hit.object.matrixWorld);
                    normal.applyMatrix3(normalMatrix).normalize();
                }
                const pos = hit.point.clone().add(normal.multiplyScalar(0.5));
                const blockSize = 1.0;
                const snappedX = Math.floor(pos.x / blockSize) * blockSize + (blockSize / 2);
                const snappedY = Math.floor(pos.y / blockSize) * blockSize + (blockSize / 2);
                const snappedZ = Math.floor(pos.z / blockSize) * blockSize + (blockSize / 2);

                this.targetWireframe.position.set(snappedX, snappedY, snappedZ);
                this.targetWireframe.visible = true;
                this.targetWireframe.material.color.setHex(0xffffff); // White for building
            } else {
                // Hovering an Object/Placed Block -> Highlight it for mining
                let rootObj = obj;
                while (rootObj.parent && rootObj.parent !== this.scene && rootObj.parent.type !== 'Scene') {
                    if (rootObj.userData && rootObj.userData.isObstacle) break;
                    rootObj = rootObj.parent;
                }

                // Try to get a bounding box center
                const box = new THREE.Box3().setFromObject(rootObj);
                if (!box.isEmpty()) {
                    box.getCenter(this.targetWireframe.position);
                    // Scale wireframe to object size roughly
                    const size = box.getSize(new THREE.Vector3());
                    this.targetWireframe.scale.set(size.x, size.y, size.z);
                    this.targetWireframe.visible = true;
                    this.targetWireframe.material.color.setHex(0xff4444); // Red for mining
                } else {
                    this.targetWireframe.visible = false;
                }
            }
        } else {
            this.targetWireframe.visible = false;
        }

        // Reset scale if it was changed
        if (this.targetWireframe.material.color.getHex() === 0xffffff) {
            this.targetWireframe.scale.set(1, 1, 1);
        }
    }

    mine(hit) {
        const obj = hit.object;

        // Check if it's a terrain mesh (walkable)
        if (this.entityManager.walkables.includes(obj)) {
            this.digTerrain(hit);
            this.ui.addSceneLog('system', 'Dug the ground');
        }
        // Check if it's an obstacle (collidable like tree, rock, or placed block)
        else {
            // Find root group or object
            let rootObj = obj;
            while (rootObj.parent && rootObj.parent !== this.scene && rootObj.parent.type !== 'Scene') {
                if (rootObj.userData && rootObj.userData.isObstacle) break;
                rootObj = rootObj.parent;
            }

            // Remove from Scene
            if (rootObj.parent) {
                rootObj.parent.remove(rootObj);
            }

            // Remove from Managers
            this.entityManager.collidables = this.entityManager.collidables.filter(c => c !== rootObj && c !== obj);
            this.entityManager.walkables = this.entityManager.walkables.filter(w => w !== rootObj && w !== obj);

            this.ui.addSceneLog('system', `Destroyed object`);
        }
    }

    build(hit) {
        // Calculate position based on face normal
        const normal = hit.face ? hit.face.normal.clone() : new THREE.Vector3(0, 1, 0);

        // Apply normal's rotation from the object (if object is rotated)
        if (hit.object && hit.face) {
            const normalMatrix = new THREE.Matrix3().getNormalMatrix(hit.object.matrixWorld);
            normal.applyMatrix3(normalMatrix).normalize();
        }

        // Add a small bias along the normal to get the grid cell *outside* the face
        const pos = hit.point.clone().add(normal.multiplyScalar(0.5));

        // Snap to 1x1 grid
        const blockSize = 1.0;
        const snappedX = Math.floor(pos.x / blockSize) * blockSize + (blockSize / 2);
        const snappedY = Math.floor(pos.y / blockSize) * blockSize + (blockSize / 2);
        const snappedZ = Math.floor(pos.z / blockSize) * blockSize + (blockSize / 2);

        // Prevent placing inside the player
        const playerPos = this.game.playerController.mesh.position;
        const dist = Math.sqrt((snappedX - playerPos.x) ** 2 + (snappedY - playerPos.y) ** 2 + (snappedZ - playerPos.z) ** 2);
        if (dist < 1.0) {
            this.ui.addSceneLog('system', 'Cannot place block inside player');
            return;
        }

        const geo = new THREE.BoxGeometry(blockSize, blockSize, blockSize);
        const activeMat = this.materials[this.activeMaterialIndex];
        const block = new THREE.Mesh(geo, activeMat);

        block.position.set(snappedX, snappedY, snappedZ);
        block.castShadow = true;
        block.receiveShadow = true;

        // Mark as obstacle and walkable
        block.userData.isObstacle = true;
        block.userData.isPlacedBlock = true;
        block.userData.radius = blockSize / 2;

        this.scene.add(block);
        this.entityManager.collidables.push(block);
        this.entityManager.walkables.push(block);

        this.ui.addSceneLog('system', 'Placed block');
    }

    digTerrain(hit) {
        const mesh = hit.object;
        const geometry = mesh.geometry;
        if (!geometry || !geometry.attributes.position) return;

        const positions = geometry.attributes.position;

        // We need to modify the Z coordinate (since terrain is X/Y flat and rotated -PI/2) 
        // Or if it's already rotated, we might be modifying Z in local space (which is Y in world space).
        // Let's rely on local space distance.
        const localPoint = mesh.worldToLocal(hit.point.clone());
        const digRadius = 2.0;    // Area of effect
        const digDepth = 0.5;     // How deep to dig per click

        let modified = false;

        const vec = new THREE.Vector3();
        for (let i = 0; i < positions.count; i++) {
            vec.fromBufferAttribute(positions, i);

            // Calculate distance in local X,Y plane to the hit point
            const distX = vec.x - localPoint.x;
            const distY = vec.y - localPoint.y;
            const dist = Math.sqrt(distX * distX + distY * distY);

            if (dist < digRadius) {
                // Smooth falloff based on distance
                const influence = 1.0 - (dist / digRadius);
                const currentZ = positions.getZ(i);

                // Lower the terrain Z coordinate
                positions.setZ(i, currentZ - (digDepth * influence));
                modified = true;
            }
        }

        if (modified) {
            positions.needsUpdate = true;
            geometry.computeVertexNormals(); // Fix lighting
        }
    }
}
