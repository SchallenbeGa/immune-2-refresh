import { Bus } from '@immune/events/Bus';
import { History } from '@immune/canvas/history/Stack';
import { Logger } from '@immune/debug/Logger';

/**
 * The Sixth Sense.
 * Normalizes input handling.
 */
class InputManager {
    constructor() {
        this.keys = new Set();
        this._bind();
    }

    _bind() {
        window.addEventListener('keydown', (e) => this._onKeyDown(e));
        window.addEventListener('keyup', (e) => this._onKeyUp(e));
    }

    _onKeyDown(e) {
        this.keys.add(e.code);

        // Global Shortcuts (only if not writing text)
        if (document.activeElement.tagName === 'INPUT' || document.activeElement.tagName === 'TEXTAREA') return;

        // Undo: Ctrl+Z or Cmd+Z
        if ((e.metaKey || e.ctrlKey) && e.key === 'z') {
            e.preventDefault();
            if (e.shiftKey) {
                History.redo(); // Cmd+Shift+Z
            } else {
                History.undo();
            }
        }

        // Redo: Ctrl+Y
        if ((e.metaKey || e.ctrlKey) && e.key === 'y') {
            e.preventDefault();
            History.redo();
        }

        // Debug: Ctrl+Alt+D (for example)
        if (e.ctrlKey && e.altKey && e.key === 'd') {
            e.preventDefault();
            Bus.emit('sys:debug_toggle');
        }

        // Omni Palette: Cmd+K
        if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
            e.preventDefault();
            Bus.emit('ui:omni_toggle');
        }

        Bus.emit('input:keydown', e.code);
    }

    _onKeyUp(e) {
        this.keys.delete(e.code);
        Bus.emit('input:keyup', e.code);
    }

    isPressed(code) {
        return this.keys.has(code);
    }
}

export const Input = new InputManager();
