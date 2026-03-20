import { Config } from '../config';
import { Logger } from '../debug/Logger';
import { Bus } from '../events/Bus';

/**
 * The Neural Link.
 * Manages the WebSocket connection to the Python Brain.
 */
class SocketClient {
    constructor() {
        this.socket = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.msgQueue = [];
        this.pendingRequests = new Map();

        // Bind context
        this._handleOpen = this._handleOpen.bind(this);
        this._handleMessage = this._handleMessage.bind(this);
        this._handleClose = this._handleClose.bind(this);
        this._handleError = this._handleError.bind(this);
    }

    /**
     * Establish the connection.
     */
    connect() {
        if (this.socket && (this.socket.readyState === WebSocket.OPEN || this.socket.readyState === WebSocket.CONNECTING)) {
            return;
        }

        Logger.net(`Connecting to ${Config.NET.WS_URL}...`);

        try {
            this.socket = new WebSocket(Config.NET.WS_URL);
            this.socket.onopen = this._handleOpen;
            this.socket.onmessage = this._handleMessage;
            this.socket.onclose = this._handleClose;
            this.socket.onerror = this._handleError;
        } catch (e) {
            Logger.error("Socket instantiation failed", e);
            this._scheduleReconnect();
        }
    }

    /**
     * Send a message to the Brain.
     * @param {string} event_type - E.g. 'user_message', 'design_task'
     * @param {Object} data - Payload
     * @returns {Promise<any>} Response from the Brain (if applicable)
     */
    ask(event_type, data = {}) {
        return new Promise((resolve, reject) => {
            const req_id = crypto.randomUUID();

            const packet = {
                event: event_type,
                data: {
                    ...data,
                    req_id: req_id,
                    user_id: window.AUTH_USER_ID || 'guest',
                    api_token: window.AUTH_TOKEN || '',
                }
            };

            // Store the promise
            this.pendingRequests.set(req_id, { resolve, reject, timestamp: Date.now() });

            this.send(packet);
        });
    }

    /**
     * Low-level send. Handles queueing if offline.
     * @param {Object} packet 
     */
    send(packet) {
        const payload = JSON.stringify(packet);

        if (this.isConnected) {
            Logger.net(`>> Sending: ${packet.event}`, packet);
            this.socket.send(payload);
        } else {
            Logger.warn(`Socket offline. Queueing packet: ${packet.event}`);
            this.msgQueue.push(payload);
        }
    }

    _handleOpen() {
        Logger.net("Connected.");
        this.isConnected = true;
        this.reconnectAttempts = 0;
        Bus.emit('net:connected');

        this._flushQueue();
    }

    _handleMessage(event) {
        try {
            const msg = JSON.parse(event.data);
            Logger.net(`<< Received: ${msg.event}`, msg);

            // 1. Check if it's a response to a request
            if (msg.data && msg.data.req_id && this.pendingRequests.has(msg.data.req_id)) {
                // Determine if this is a final response or a stream chunk
                // For now, let's assume 'responseEnd' or 'responseReady' resolves it
                // Or we might iterate on this protocol.
                // If it's just a general event matching an ID, we might resolve.

                // For standard 'ack' or simple response:
                // const req = this.pendingRequests.get(msg.data.req_id);
                // req.resolve(msg.data);
                // this.pendingRequests.delete(msg.data.req_id);
            }

            // 2. Emit to the Bus for anyone listening
            Bus.emit(`net:${msg.event}`, msg.data);

            // Also emit generic
            Bus.emit('net:message', msg);

        } catch (e) {
            Logger.error("Failed to parse incoming message", e);
        }
    }

    _handleClose(event) {
        Logger.net(`Socket closed (Code: ${event.code}).`);
        this.isConnected = false;
        Bus.emit('net:disconnected');
        this._scheduleReconnect();
    }

    _handleError(event) {
        Logger.error("Socket error", event);
        // Error usually leads to close, so logic is handled there.
    }

    _scheduleReconnect() {
        if (this.reconnectAttempts >= Config.NET.MAX_RETRIES) {
            Logger.error("Max reconnect attempts reached. Giving up.");
            return;
        }

        const delay = Config.NET.RECONNECT_INTERVAL * (Math.pow(1.5, this.reconnectAttempts));
        Logger.net(`Reconnecting in ${Math.round(delay)}ms...`);

        setTimeout(() => {
            this.reconnectAttempts++;
            this.connect();
        }, delay);
    }

    _flushQueue() {
        if (this.msgQueue.length === 0) return;

        Logger.net(`Flushing ${this.msgQueue.length} queued messages.`);
        while (this.msgQueue.length > 0 && this.isConnected) {
            const payload = this.msgQueue.shift();
            this.socket.send(payload);
        }
    }
}

export const Net = new SocketClient();
