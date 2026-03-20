// src/lib/websocket.js
// Native WebSocket connection to Python master (same as immune/config.js pattern)

export class WebSocketService {
    constructor(authService) {
        this.authService = authService;
        this.socket = null;
        this.callbacks = {};
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxRetries = 10;
        this.reconnectInterval = 3000;
    }

    getWsUrl() {
        // Dev: localhost Python master, Prod: wss.gabriel0.com
        const baseUrl = this.authService.baseUrl;
        if (baseUrl.includes('localhost') || baseUrl.includes('127.0.0.1')) {
            return 'ws://localhost:8765';
        }
        return 'wss://wss.gabriel0.com/laravel';
    }

    async connect() {
        if (!this.authService.isAuthenticated || !this.authService.user) {
            console.log('WebSocket: User not authenticated, skipping');
            return false;
        }

        if (this.socket && (this.socket.readyState === WebSocket.OPEN || this.socket.readyState === WebSocket.CONNECTING)) {
            return true;
        }

        const url = this.getWsUrl();
        console.log(`WebSocket: Connecting to ${url}...`);

        try {
            this.socket = new WebSocket(url);

            this.socket.onopen = () => {
                console.log('WebSocket: Connected');
                this.isConnected = true;
                this.reconnectAttempts = 0;
                this._broadcastStatus('connected');

                // Identify ourselves to the Python master
                this.send({
                    event: 'identify',
                    data: {
                        user_id: this.authService.user.id,
                        source: 'extension'
                    }
                });
            };

            this.socket.onmessage = (event) => {
                try {
                    const msg = JSON.parse(event.data);
                    console.log(`WebSocket: << ${msg.event}`, msg);
                    this._handleEvent(msg.event, msg.data || msg);
                } catch (e) {
                    console.error('WebSocket: Failed to parse message', e);
                }
            };

            this.socket.onclose = (event) => {
                console.log(`WebSocket: Closed (code: ${event.code})`);
                this.isConnected = false;
                this._broadcastStatus('disconnected');
                this._scheduleReconnect();
            };

            this.socket.onerror = (err) => {
                console.error('WebSocket: Error', err);
                this._broadcastStatus('error');
            };

            return true;
        } catch (e) {
            console.error('WebSocket: Connection failed', e);
            this._scheduleReconnect();
            return false;
        }
    }

    disconnect() {
        if (this.socket) {
            this.socket.close();
            this.socket = null;
            this.isConnected = false;
        }
    }

    send(msg) {
        if (this.socket && this.socket.readyState === WebSocket.OPEN) {
            this.socket.send(JSON.stringify(msg));
        }
    }

    on(event, callback) {
        if (!this.callbacks[event]) {
            this.callbacks[event] = [];
        }
        this.callbacks[event].push(callback);
    }

    _handleEvent(event, data) {
        if (this.callbacks[event]) {
            this.callbacks[event].forEach(cb => cb(data));
        }
    }

    _broadcastStatus(status) {
        chrome.runtime.sendMessage({
            action: 'wsStatus',
            status: status
        }).catch(() => { }); // Ignore if no listeners
    }

    _scheduleReconnect() {
        if (this.reconnectAttempts >= this.maxRetries) {
            console.error('WebSocket: Max reconnect attempts reached');
            return;
        }
        const delay = this.reconnectInterval * Math.pow(1.5, this.reconnectAttempts);
        console.log(`WebSocket: Reconnecting in ${Math.round(delay)}ms...`);
        setTimeout(() => {
            this.reconnectAttempts++;
            this.connect();
        }, delay);
    }
}
