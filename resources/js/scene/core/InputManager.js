
import * as THREE from 'three';

export class InputManager {
    constructor(domElement, handlers) {
        this.domElement = domElement;
        this.handlers = handlers || {}; // { onChatToggle, onInteract, onFlashlight, onBotToggle, onMouseClick, onMouseMove }

        // State
        this.mouse = new THREE.Vector2();

        this.setupListeners();
    }

    setupListeners() {
        // Keyboard
        document.addEventListener('keydown', this.onKeyDown.bind(this));
        document.addEventListener('keyup', this.onKeyUp.bind(this));

        // Mouse
        this.domElement.addEventListener('pointerdown', this.onMouseClick.bind(this), false);
        this.domElement.addEventListener('contextmenu', (e) => e.preventDefault(), false); // Prevent context menu for right click
        this.domElement.addEventListener('mousemove', this.onMouseMove.bind(this), false);
        this.domElement.addEventListener('resize', this.onWindowResize.bind(this), false);
        window.addEventListener('resize', this.onWindowResize.bind(this), false);
    }

    onKeyDown(event) {
        // T key toggles chat
        if (event.code === 'KeyT') {
            if (this.handlers.onChatToggle) this.handlers.onChatToggle();
            return;
        }

        // Pass other keys to player controller via state or let controller handle its own keys?
        // Note: PlayerController usually handles WASD. In scene.js, it seems PlayerController handles it internally 
        // OR scene.js was filtering them.
        // Looking at scene.js lines 288+: it says "Handled by PlayerController" for WASD.
        // But PlayerController might need to be notified or it adds its own listeners.
        // Assuming PlayerController adds its own listeners or we check state in update loop.
        // The original check "if (this.isChatOpen) return;" suggests we need to block input if chat is open.

        if (this.handlers.isChatOpen && this.handlers.isChatOpen()) return;

        switch (event.code) {
            case 'Space':
                // Handled by PlayerController (usually)
                break;
            case 'KeyE':
                if (this.handlers.onInteract) this.handlers.onInteract();
                break;
            case 'KeyL':
                if (this.handlers.onFlashlight) this.handlers.onFlashlight();
                break;
            case 'KeyB':
                if (this.handlers.onBotToggle) this.handlers.onBotToggle();
                break;
            case 'KeyP':
                if (this.handlers.onAutoPilotToggle) this.handlers.onAutoPilotToggle();
                break;
            case 'Digit1':
                if (this.handlers.onMaterialSelect) this.handlers.onMaterialSelect(0);
                break;
            case 'Digit2':
                if (this.handlers.onMaterialSelect) this.handlers.onMaterialSelect(1);
                break;
            case 'Digit3':
                if (this.handlers.onMaterialSelect) this.handlers.onMaterialSelect(2);
                break;
            case 'Digit4':
                if (this.handlers.onMaterialSelect) this.handlers.onMaterialSelect(3);
                break;
        }
    }

    onKeyUp(event) {
        // PlayerController handles logic
    }

    onMouseClick(event) {
        const rect = this.domElement.getBoundingClientRect();
        this.mouse.x = ((event.clientX - rect.left) / rect.width) * 2 - 1;
        this.mouse.y = -((event.clientY - rect.top) / rect.height) * 2 + 1;

        if (this.handlers.onMouseClick) {
            this.handlers.onMouseClick(this.mouse, event.button);
        }
    }

    onMouseMove(event) {
        if (this.handlers.onMouseMove) this.handlers.onMouseMove(event);
    }

    onWindowResize() {
        if (this.handlers.onResize) this.handlers.onResize();
    }
}
