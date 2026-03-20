(function () {
    const config = window.immuneConfig || {};
    const API_ENDPOINT = config.endpoint || 'https://gabriel0.com/api/shopify/record';
    const SHOP_DOMAIN = config.shop || (window.Shopify ? window.Shopify.shop : window.location.hostname);

    // Generate a session ID
    function generateUUID() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = Math.random() * 16 | 0, v = c == 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    const sessionId = localStorage.getItem('immune_session_id') || generateUUID();
    localStorage.setItem('immune_session_id', sessionId);

    // Load rrweb from CDN
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/rrweb@latest/dist/record/rrweb-record.min.js';
    script.onload = function () {
        let events = [];

        rrwebRecord({
            emit(event) {
                events.push(event);
                // Send in chunks of 50 events or every 10 seconds
                if (events.length >= 50) {
                    sendEvents();
                }
            },
        });

        function sendEvents() {
            if (events.length === 0) return;

            const eventsToSend = [...events];
            events = [];

            fetch(API_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    session_id: sessionId,
                    shop: SHOP_DOMAIN,
                    events: eventsToSend,
                }),
            }).catch(err => {
                console.error('Failed to send session recording:', err);
                // Optionally put back events to retry? For now, we drop to avoid memory leak
            });
        }

        // Send remaining events on unload
        window.addEventListener('beforeunload', sendEvents);

        // Periodic send
        setInterval(sendEvents, 10000);
    };
    document.head.appendChild(script);
})();
