import { Logger } from '../debug/Logger';

/**
 * The Central Nervous System.
 * A pure Pub/Sub implementation to decouple modules.
 */
class EventBus {
    constructor() {
        this.listeners = new Map();
    }

    /**
     * Subscribe to an event.
     * @param {string} event - Event name (e.g., 'net:connected')
     * @param {Function} callback - Function to run
     * @param {Object} [context] - 'this' context
     */
    on(event, callback, context = null) {
        if (!this.listeners.has(event)) {
            this.listeners.set(event, []);
        }
        this.listeners.get(event).push({ callback, context });
    }

    /**
     * Unsubscribe from an event.
     * @param {string} event 
     * @param {Function} callback 
     */
    off(event, callback) {
        if (!this.listeners.has(event)) return;

        const subs = this.listeners.get(event);
        const index = subs.findIndex(s => s.callback === callback);

        if (index !== -1) {
            subs.splice(index, 1);
        }
    }

    /**
     * Emit an event to all subscribers.
     * @param {string} event 
     * @param {*} payload 
     */
    emit(event, payload = null) {
        // Logger.sys(`Event: ${event}`, payload); // Verbose!

        if (!this.listeners.has(event)) return;

        this.listeners.get(event).forEach(sub => {
            try {
                sub.callback.call(sub.context, payload);
            } catch (e) {
                Logger.error(`Error in event listener for [${event}]`, e);
            }
        });
    }
}

export const Bus = new EventBus();
