import * as THREE from 'three';

export class PlayerBot {
    constructor(playerController) {
        this.controller = playerController;
        this.enabled = false;

        // State
        this.state = 'IDLE'; // IDLE, WANDER, STUCK
        this.timer = 0;
        this.actionTimer = 0;

        // Stuck Detection
        this.lastPosition = new THREE.Vector3();
        this.stuckCheckTimer = 0;
        this.stuckThreshold = 0.5; // Seconds to check
        this.minMoveDistance = 0.1;

        console.log('[PlayerBot] Initialized. Press "B" to toggle.');
    }

    setEnabled(enabled) {
        this.enabled = enabled;
        console.log(`[PlayerBot] ${enabled ? 'ENABLED' : 'DISABLED'}`);
        if (!enabled) {
            this.resetControls();
        }
    }

    resetControls() {
        this.controller.moveForward = false;
        this.controller.moveBackward = false;
        this.controller.moveLeft = false;
        this.controller.moveRight = false;
        this.controller.canJump = false; // logic in controller resets this anyway usually
    }

    update(delta) {
        if (!this.enabled) return;

        this.timer += delta;
        this.actionTimer -= delta;

        // 1. STUCK DETECTION
        this.stuckCheckTimer += delta;
        if (this.stuckCheckTimer > 1.0) {
            // Check every second
            const dist = this.controller.mesh.position.distanceTo(this.lastPosition);

            // If we are supposed to be moving but haven't moved enough
            if ((this.controller.moveForward || this.controller.moveBackward) && dist < this.minMoveDistance) {
                console.warn('[PlayerBot] Stuck detected! Initiating unstuck protocol.');
                this.state = 'STUCK';
                this.actionTimer = 2.0; // Spend 2 seconds trying to unstuck
            }

            this.lastPosition.copy(this.controller.mesh.position);
            this.stuckCheckTimer = 0;
        }

        // 2. STATE MACHINE
        if (this.state === 'STUCK') {
            this.unstuckBehavior(delta);
        } else {
            this.wanderBehavior(delta);
        }
    }

    wanderBehavior(delta) {
        // Pick new action if timer expired
        if (this.actionTimer <= 0) {
            this.pickRandomAction();
        }

        // Random Jump (occasional)
        if (Math.random() < 0.005) {
            this.controller.velocity.y += 10; // Simple jump trigger if physics allows
            // Note: Controller usually handles jump input via 'Space' which sets velocity. 
            // We can directly manipulate velocity or simulate input:
            // But controller.canJump flag might prevent double jumps.
            // Let's rely on controller.canJump logic if possible, or force it.
            // checking controller implementation: input sets velocity.y += 20 if canJump.
            if (this.controller.canJump) {
                this.controller.velocity.y += 15;
                this.controller.canJump = false;
            }
        }
    }

    unstuckBehavior(delta) {
        if (this.actionTimer <= 0) {
            console.log('[PlayerBot] Unstuck attempt finished. Resuming wander.');
            this.state = 'WANDER';
            this.pickRandomAction();
            return;
        }

        // Unstuck Strategy: Jump + Back + Random Turn
        this.controller.moveForward = false;
        this.controller.moveBackward = true;
        this.controller.moveLeft = Math.random() > 0.5;
        this.controller.moveRight = !this.controller.moveLeft;

        if (this.controller.canJump && Math.random() < 0.1) {
            this.controller.velocity.y += 15;
            this.controller.canJump = false;
        }
    }

    pickRandomAction() {
        // Reset
        this.resetControls();

        // 80% chance to move forward
        if (Math.random() < 0.8) {
            this.controller.moveForward = true;
        } else {
            // 20% IDLE or BACK
            if (Math.random() < 0.5) {
                this.controller.moveBackward = true;
            }
            // else remain idle
        }

        // Turn
        const rand = Math.random();
        if (rand < 0.3) {
            this.controller.moveLeft = true;
        } else if (rand > 0.7) {
            this.controller.moveRight = true;
        }

        // Random duration for this action
        this.actionTimer = 1.0 + Math.random() * 3.0;
    }
}
