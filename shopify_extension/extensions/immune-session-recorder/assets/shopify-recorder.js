(function () {
    const config = window.immuneConfig || {};
    const API_ENDPOINT = config.endpoint || 'https://gabriel0.com/api/shopify/record';
    const SHOP_DOMAIN = config.shop || (window.Shopify ? window.Shopify.shop : window.location.hostname);
    const CONFIG_ENDPOINT = 'https://gabriel0.com/api/shopify/config';

    function generateUUID() {
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = Math.random() * 16 | 0, v = c == 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    const sessionId = localStorage.getItem('immune_session_id') || generateUUID();
    localStorage.setItem('immune_session_id', sessionId);

    function getDeviceType() {
        const ua = navigator.userAgent;
        if (/(tablet|ipad|playbook|silk)|(android(?!.*mobi))/i.test(ua)) {
            return "tablet";
        }
        if (/Mobile|Android|iP(hone|od)|IEMobile|BlackBerry|Kindle|Silk-Accelerated|(hpw|web)OS|Opera M(obi|ini)/.test(ua)) {
            return "mobile";
        }
        return "desktop";
    }

    function checkUrlRules(rules) {
        if (!rules || rules.length === 0) return true;

        const path = window.location.pathname;
        let allowed = true;
        let hasAllowRules = false;

        // Check explicit blocks first
        for (const rule of rules) {
            const pattern = new RegExp('^' + rule.pattern.replace(/\*/g, '.*') + '$');
            const match = pattern.test(path);

            if (rule.type === 'block' && match) {
                return false; // Explicitly blocked
            }

            if (rule.type === 'allow') {
                hasAllowRules = true;
                if (match) {
                    allowed = true; // Matched an allow rule
                } else if (allowed === true) {
                    // specific logic: if we haven't matched an allow rule YET, 
                    // and we have allow rules, we enter a state where we need to match at least one.
                    // But we can't decide until we checked all.
                }
            }
        }

        // If we have allow rules, we must have matched at least one of them
        if (hasAllowRules) {
            // Re-scan to see if we matched at least one allow
            let matchedAnyAllow = false;
            for (const rule of rules) {
                if (rule.type === 'allow') {
                    const pattern = new RegExp('^' + rule.pattern.replace(/\*/g, '.*') + '$');
                    if (pattern.test(path)) {
                        matchedAnyAllow = true;
                        break;
                    }
                }
            }
            return matchedAnyAllow;
        }

        return true; // No allow rules (only blocks or empty), and we didn't get blocked above
    }

    fetch(`${CONFIG_ENDPOINT}?shop=${SHOP_DOMAIN}`)
        .then(response => response.json())
        .then(settings => {
            // 1. Enabled check
            if (settings.recording_enabled === false) {
                console.log('Immune Recorder: Disabled.');
                return;
            }

            // 2. Device check
            const currentDevice = getDeviceType();
            const allowedDevices = settings.recording_devices || ['desktop', 'mobile', 'tablet'];
            if (!allowedDevices.includes(currentDevice)) {
                console.log(`Immune Recorder: Device ${currentDevice} not targeted.`);
                return;
            }

            // 3. URL Rules check
            if (!checkUrlRules(settings.recording_url_rules)) {
                console.log('Immune Recorder: Page excluded by URL rules.');
                return;
            }

            // 4. Sample Rate
            if (Math.random() * 100 > settings.sample_rate) {
                console.log('Immune Recorder: Skipped by sample rate.');
                return;
            }

            startRecording(settings);
        })
        .catch(err => {
            console.error('Immune Recorder: Failed to fetch config', err);
            // Default safe fallback
            startRecording({
                mask_text_inputs: false,
                mask_all_inputs: false,
                ignore_classes: null
            });
        });

    function startRecording(settings) {
        const script = document.createElement('script');
        script.src = 'https://cdn.jsdelivr.net/npm/rrweb@latest/dist/record/rrweb-record.min.js';
        script.onload = function () {
            let events = [];

            const rrwebOptions = {
                emit(event) {
                    events.push(event);
                    if (events.length >= 50) sendEvents();
                },
                maskTextInput: settings.mask_text_inputs,
                maskAllInputs: settings.mask_all_inputs,
                blockClass: settings.ignore_classes || 'rr-block',
            };

            rrwebRecord(rrwebOptions);

            function sendEvents() {
                if (events.length === 0) return;
                const eventsToSend = [...events];
                events = [];

                fetch(API_ENDPOINT, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        session_id: sessionId,
                        shop: SHOP_DOMAIN,
                        events: eventsToSend,
                    }),
                }).catch(console.error);
            }

            window.addEventListener('beforeunload', sendEvents);
            setInterval(sendEvents, 10000);
        };
        document.head.appendChild(script);
    }
})();
