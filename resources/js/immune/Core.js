import { Config } from '@immune/config';
import { Logger } from '@immune/debug/Logger';
import { Bus } from '@immune/events/Bus';
import { Net } from '@immune/network/SocketClient';
// Canvas Engine import will happen in Phase 3

/**
 * IMMUNE KERNEL v3.0
 * The singleton platform that powers the application.
 */
class ImmuneCore {
    constructor() {
        this.version = "3.0.0-human-protocol";
        this.bus = Bus;
        this.net = Net;
        this.canvas = null; // Initialized later
        this.ui = {};

        this._isReady = false;

        // Expose to window for DX (Debug Mode)
        window.Immune = this;
    }

    /**
     * Boot the system.
     */
    boot() {
        if (this._isReady) return;

        Logger.sys(`Booting Immune Protocol v${this.version}...`);

        // Signal readiness
        this._isReady = true;
        this.bus.emit('sys:ready');

        // Start Neural Link
        this.net.connect();

        Logger.sys("System Ready. Online.");
    }

    /**
     * Toggle Debug Overlay
     */
    toggleDebug() {
        Config.DEBUG.ENABLED = !Config.DEBUG.ENABLED;
        Logger.sys(`Debug Mode: ${Config.DEBUG.ENABLED ? 'ON' : 'OFF'}`);
        // Refresh visible components
        this.bus.emit('sys:debug_toggle', Config.DEBUG.ENABLED);
    }
}

export const Immune = new ImmuneCore();
