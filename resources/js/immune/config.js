export const Config = {
    // Neural Link (WebSocket)
    NET: {
        WS_URL: window.location.hostname === 'localhost'
            ? 'ws://localhost:8765'
            : 'wss://wss.gabriel0.com/laravel',
        RECONNECT_INTERVAL: 3000,
        MAX_RETRIES: 10,
        PING_INTERVAL: 30000,
    },

    // Visual Cortex (Canvas)
    CANVAS: {
        BACKGROUND_COLOR: 'transparent',
        GRID_SIZE: 20,
        ZOOM_MIN: 0.1,
        ZOOM_MAX: 5.0,
    },

    // Debug Flags (DX)
    DEBUG: {
        ENABLED: import.meta.env.DEV, // True in local dev
        SHOW_HIT_BOXES: false,
        LOG_NET_TRAFFIC: true,
    }
};
