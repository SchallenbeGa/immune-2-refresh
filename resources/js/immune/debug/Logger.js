import { Config } from '../config';

/**
 * The Immune Logger
 * Provides categorized, colorful output for DX.
 */
export const Logger = {
    net: (msg, ...args) => {
        if (Config.DEBUG.LOG_NET_TRAFFIC) {
            console.log(`%c[NET] ${msg}`, 'color: #3b82f6; font-weight: bold;', ...args);
        }
    },

    ai: (msg, ...args) => {
        console.log(`%c[AI] %c${msg}`, 'color: #8b5cf6; font-weight: bold;', 'color: inherit;', ...args);
    },

    canvas: (msg, ...args) => {
        if (Config.DEBUG.ENABLED) {
            console.log(`%c[CANVAS] ${msg}`, 'color: #10b981; font-weight: bold;', ...args);
        }
    },

    ui: (msg, ...args) => {
        console.log(`%c[UI] ${msg}`, 'color: #ec4899; font-weight: bold;', ...args);
    },

    sys: (msg, ...args) => {
        console.log(`%c[SYS] ${msg}`, 'color: #64748b; font-weight: bold;', ...args);
    },

    warn: (msg, ...args) => {
        console.warn(`%c[WARN] ${msg}`, 'color: #f59e0b; font-weight: bold;', ...args);
    },

    error: (msg, error) => {
        console.error(`%c[ERR] ${msg}`, 'color: #ef4444; font-weight: bold;', error);
    }
};
