
import { SceneManager } from './scene/core/SceneManager.js';

// Expose to window for legacy access
window.JungleScene = SceneManager;

document.addEventListener('DOMContentLoaded', () => {
    if (document.getElementById('scene-canvas-container') && !window.jungleScene) {
        console.log('[Scene] Initializing Modular SceneManager...');
        window.jungleScene = new SceneManager('scene-canvas-container');
    }
});
