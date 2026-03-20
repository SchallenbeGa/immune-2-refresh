
export const FraudDetector = {
    score: 0,
    reasons: [], // {points, reason, time}
    listeners: [],
    config: {
        jumpDistancePx: 150,
        jumpPoints: 15,
        lowResPoints: 10,
        knownResPoints: 10,
        blurFreqPoints: 15,
        blurFreqThreshold: 8, // per 30s
        typingRhythmPoints: 10,
        typingWindowMs: { min: 100, max: 140 },
        typingStrikesThreshold: 10,
        webRtcRelayPoints: 20,
        webRtcSrflxPoints: 10,
        largePastePoints: 15,
        rapidFieldPastePoints: 20,
        vmDetectPoints: 12,
        touchMismatchPoints: 8,
        overlayIframePoints: 20,
        hiddenIframePoints: 10,
        screenRecordingSuspectPoints: 15,
        clipboardEventPoints: 8,
        suspiciousSubmitPoints: 25
    },

    // Public API
    addRisk(points, reason) {
        this.score = Math.min(100, Math.max(0, this.score + points));
        const r = { points, reason, time: new Date().toISOString() };
        this.reasons.push(r);
        this.listeners.forEach((cb) => {
            try { cb(this.score, r, this.reasons.slice()); } catch (e) { }
        });
    },

    onScoreChange(cb) {
        if (typeof cb === "function") this.listeners.push(cb);
    },

    getScore() { return this.score; },
    getReasons() { return this.reasons.slice(); },

    // set CSS selectors of sensitive fields to watch for paste/submit behavior
    setSensitiveFields(selectors) {
        if (!Array.isArray(selectors)) return;
        this._sensitiveFields = selectors;
        attachSensitiveFieldHandlers();
    },

    // optional microphone check (privacy-safe only when explicitly requested)
    async requestMicrophoneCheck(timeoutMs = 5000) {
        // Returns {hasAudioInput, micAccessGranted, ambientLevel, inference}
        if (!navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) {
            return { error: "MediaDevice API not available" };
        }

        let hasAudioInput = false;
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            hasAudioInput = devices.some(d => d.kind === "audioinput");
        } catch (err) {
            // ignore
        }

        // DO NOT request microphone unless the site explicitly calls this method.
        // When called, request audio-only permission briefly and measure ambient activity.
        let micAccessGranted = false;
        let ambientLevel = 0;
        let inference = "unknown";

        try {
            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            micAccessGranted = true;

            // analyze a short sample (up to timeoutMs)
            const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
            const source = audioCtx.createMediaStreamSource(stream);
            const analyser = audioCtx.createAnalyser();
            analyser.fftSize = 2048;
            source.connect(analyser);
            const data = new Uint8Array(analyser.fftSize);

            const sampleStart = performance.now();
            // sample for 300ms
            await new Promise((resolve) => {
                const read = () => {
                    analyser.getByteTimeDomainData(data);
                    // compute RMS-ish
                    let sum = 0;
                    for (let i = 0; i < data.length; i++) {
                        const v = (data[i] - 128) / 128;
                        sum += v * v;
                    }
                    ambientLevel = Math.sqrt(sum / data.length);
                    if (performance.now() - sampleStart > Math.min(timeoutMs, 800)) {
                        resolve();
                    } else {
                        requestAnimationFrame(read);
                    }
                };
                read();
            });

            // simple inference:
            // - ambientLevel > 0.02 likely indicates voice/audio activity (someone speaking, or call)
            if (ambientLevel > 0.02) {
                inference = "ambient audio detected (possible call or background speech)";
                this.addRisk(8, "Microphone ambient audio detected during optional check");
            } else {
                inference = "no significant ambient audio detected";
            }

            // stop tracks and close context
            stream.getTracks().forEach(t => t.stop());
            audioCtx.close();
        } catch (err) {
            micAccessGranted = false;
            inference = "microphone access denied or unavailable";
        }

        return { hasAudioInput, micAccessGranted, ambientLevel, inference };
    }
};

// -------------------------
// Internal state & helpers
// -------------------------
let lastMouse = null;
let blurCount = 0;
let lastKeyTime = 0;
let typingStrikes = 0;
let observedTouch = false;
let observedMouse = false;
let recentPasteHistory = []; // {time, size, selector}
let submitTimestamps = []; // submit events for heuristic analysis
let _sensitiveFields = []; // selectors

FraudDetector._sensitiveFields = _sensitiveFields;

function nowMs() { return performance.now(); }

// small utility: normalize selector -> element list
function nodesFromSelectors(selectors) {
    const nodes = [];
    selectors.forEach((s) => {
        try {
            document.querySelectorAll(s).forEach(n => nodes.push(n));
        } catch (e) { }
    });
    return nodes;
}

// -------------------------
// 1) Mouse jump detection
// -------------------------
document.addEventListener("mousemove", (e) => {
    observedMouse = true;
    if (!lastMouse) {
        lastMouse = { x: e.clientX, y: e.clientY };
        return;
    }
    const dx = e.clientX - lastMouse.x;
    const dy = e.clientY - lastMouse.y;
    const distance = Math.sqrt(dx * dx + dy * dy);

    if (distance > FraudDetector.config.jumpDistancePx) {
        FraudDetector.addRisk(FraudDetector.config.jumpPoints, "Suspicious mouse teleport / remote cursor behavior");
    }
    lastMouse = { x: e.clientX, y: e.clientY };
}, { passive: true });

// -------------------------
// 2) Low-resolution / known remote res
// -------------------------
(function checkResolution() {
    try {
        const w = window.innerWidth;
        const h = window.innerHeight;
        const lowRes = w < 950 || h < 600;
        const knownRemoteRes = (
            (w === 1024 && h === 768) ||
            (w === 1280 && h === 720) ||
            (w === 1366 && h === 768)
        );
        if (lowRes) FraudDetector.addRisk(FraudDetector.config.lowResPoints, "Very low resolution — common in remote desktop sessions");
        if (knownRemoteRes) FraudDetector.addRisk(FraudDetector.config.knownResPoints, "Using classic remote-desktop resolution");
    } catch (err) { }
})();

// -------------------------
// 3) Abnormal blur/focus frequency
// -------------------------
window.addEventListener("blur", () => { blurCount++; });
setInterval(() => {
    if (blurCount >= FraudDetector.config.blurFreqThreshold) {
        FraudDetector.addRisk(FraudDetector.config.blurFreqPoints, "Frequent window switching — possible remote assistance");
    }
    blurCount = 0;
}, 30000);

// -------------------------
// 4) Typing rhythm analysis
// -------------------------
document.addEventListener("keydown", () => {
    const t = nowMs();
    if (lastKeyTime !== 0) {
        const diff = t - lastKeyTime;
        if (diff >= FraudDetector.config.typingWindowMs.min && diff <= FraudDetector.config.typingWindowMs.max) {
            typingStrikes++;
            if (typingStrikes > FraudDetector.config.typingStrikesThreshold) {
                FraudDetector.addRisk(FraudDetector.config.typingRhythmPoints, "Even remote-typing rhythm detected");
                typingStrikes = 0;
            }
        } else {
            // decay strikes slowly
            typingStrikes = Math.max(0, typingStrikes - 1);
        }
    }
    lastKeyTime = t;
}, { passive: true });

// -------------------------
// 5) WebRTC ICE pattern detection
// -------------------------
(function doWebRtcCheck() {
    if (!window.RTCPeerConnection) return;
    try {
        const pc = new RTCPeerConnection({ iceServers: [] });
        pc.onicecandidate = event => {
            if (!event.candidate || !event.candidate.candidate) return;
            const c = event.candidate.candidate.toLowerCase();
            if (c.includes("relay")) {
                FraudDetector.addRisk(FraudDetector.config.webRtcRelayPoints, "WebRTC relay routing — possible remote desktop environment");
            }
            if (c.includes("typ srflx") || c.includes("typ srflx")) {
                FraudDetector.addRisk(FraudDetector.config.webRtcSrflxPoints, "Symmetric NAT / reflexive candidate — unusual routing");
            }
        };
        // create small data channel
        pc.createDataChannel("fd");
        pc.createOffer().then(offer => pc.setLocalDescription(offer)).catch(() => { });
        // tear down after small timeout
        setTimeout(() => { try { pc.close(); } catch (e) { } }, 3000);
    } catch (err) { }
})();

// -------------------------
// 6) Copy/paste spoof detection
// -------------------------
document.addEventListener("paste", (ev) => {
    try {
        observedMouse = observedMouse || false;
        const clipboardData = ev.clipboardData || window.clipboardData;
        const text = clipboardData ? (clipboardData.getData('Text') || '') : '';
        const size = text.length;
        recentPasteHistory.push({ time: Date.now(), size, target: ev.target ? cssPath(ev.target) : null });

        // large paste into fields is suspicious (password / account numbers should not be pasted)
        if (size > 100) {
            FraudDetector.addRisk(FraudDetector.config.largePastePoints, `Large clipboard paste detected (${size} chars)`);
        }

        // paste into sensitive fields shortly before submit is suspicious.
        // we'll analyze later on submit.
    } catch (err) { }
}, { passive: true });

// Also detect programmatic clipboard usage via execCommand attempts
(function wrapExecCommand() {
    try {
        const orig = Document.prototype.execCommand;
        Document.prototype.execCommand = function (cmd, userInterface, value) {
            try {
                if (cmd && (cmd.toLowerCase() === 'paste' || cmd.toLowerCase() === 'copy')) {
                    FraudDetector.addRisk(FraudDetector.config.clipboardEventPoints, "Programmatic clipboard execCommand detected");
                }
            } catch (e) { }
            return orig.apply(this, arguments);
        };
    } catch (e) { }
})();

// -------------------------
// 7) Sensitive-field paste + rapid submit detection
// -------------------------
function attachSensitiveFieldHandlers() {
    if (!_sensitiveFields || _sensitiveFields.length === 0) return;
    const nodes = nodesFromSelectors(_sensitiveFields);
    nodes.forEach(n => {
        n.addEventListener('paste', (ev) => {
            const t = Date.now();
            recentPasteHistory.push({ time: t, size: (ev.clipboardData ? (ev.clipboardData.getData('Text') || '').length : 0), selector: cssPath(ev.target) });
        }, { passive: true });
    });
}

// Helper to compute css path for element (best-effort)
function cssPath(el) {
    if (!el) return null;
    const parts = [];
    while (el && el.nodeType === 1 && el.tagName.toLowerCase() !== 'html') {
        let part = el.tagName.toLowerCase();
        if (el.id) {
            part += '#' + el.id;
            parts.unshift(part);
            break;
        } else {
            // add nth-child
            const parent = el.parentNode;
            if (!parent) {
                parts.unshift(part);
            } else {
                const siblings = Array.from(parent.children).filter(n => n.tagName === el.tagName);
                if (siblings.length > 1) {
                    const index = 1 + Array.prototype.indexOf.call(parent.children, el);
                    part += `:nth-child(${index})`;
                }
                parts.unshift(part);
            }
        }
        el = el.parentNode;
    }
    return parts.join(' > ');
}

// submit detection - watch for 'submit' and clicks on buttons that look like transfer
document.addEventListener('submit', (ev) => {
    const t = Date.now();
    submitTimestamps.push(t);
    // analyze recent paste -> submit sequence
    analyzePasteSubmitSequence(t);
}, true);

document.addEventListener('click', (ev) => {
    console.info("FraudDetector loaded. Current score:", FraudDetector.getScore());
    const tgt = ev.target;
    if (!tgt) return;
    const role = (tgt.getAttribute && (tgt.getAttribute('type') || tgt.getAttribute('role') || tgt.id || tgt.className || '')).toString().toLowerCase();
    // heuristics: if clicked element has id/class like "transfer", "send", "confirm" treat as submit
    if (/\b(transfer|send|confirm|pay|submit)\b/.test(role)) {
        const t = Date.now();
        submitTimestamps.push(t);
        analyzePasteSubmitSequence(t);
    }
}, true);

function analyzePasteSubmitSequence(submitTime) {
    const recentPastes = recentPasteHistory.filter(p => (submitTime - p.time) < 5000); // 5s
    if (recentPastes.length > 0) {
        // large paste then immediate submit is highly suspicious
        const maxSize = Math.max(...recentPastes.map(p => p.size || 0));
        if (maxSize > 20) {
            FraudDetector.addRisk(FraudDetector.config.rapidFieldPastePoints, "Rapid paste into form followed by submit — possible remote attacker or coerced action");
        } else {
            FraudDetector.addRisk(8, "Paste into field followed by submit within 5s — suspicious flow");
        }
    }

    // clear recent
    recentPasteHistory = recentPasteHistory.filter(p => (submitTime - p.time) >= 5000);
}

// -------------------------
// 8) Virtual Machine / VM heuristics
// -------------------------
(function vmHeuristics() {
    try {
        const ua = (navigator.userAgent || "").toLowerCase();
        const platform = (navigator.platform || "").toLowerCase();
        if (/vmware|virtualbox|vbox|hyper-v|parallels/i.test(ua + ' ' + platform)) {
            FraudDetector.addRisk(FraudDetector.config.vmDetectPoints, "User agent indicates possible VM (vmware/virtualbox/parallels/hyper-v)");
        }

        // WebGL renderer check (SwiftShader, VirtualBox -> "VirtualBox Graphics Adapter")
        try {
            const canvas = document.createElement('canvas');
            const gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            if (gl) {
                const dbg = gl.getExtension('WEBGL_debug_renderer_info');
                if (dbg) {
                    const renderer = gl.getParameter(dbg.UNMASKED_RENDERER_WEBGL) || "";
                    const vendor = gl.getParameter(dbg.UNMASKED_VENDOR_WEBGL) || "";
                    const r = (renderer + ' ' + vendor).toLowerCase();
                    if (/swiftshader|virtualbox|vbox|vmware|llvmpipe|virgl|mesa/i.test(r)) {
                        FraudDetector.addRisk(FraudDetector.config.vmDetectPoints, "GPU renderer suggests virtualized environment or software renderer");
                    }
                }
            }
        } catch (e) { }
    } catch (e) { }
})();

// -------------------------
// 9) Touchscreen vs mouse mismatch
// -------------------------
(function touchMismatch() {
    // observe touchstart to mark real touch observed
    document.addEventListener('touchstart', () => { observedTouch = true; }, { passive: true });
    // if device reports touch capabilities but we see mouse events and no touch events -> mismatch
    setTimeout(() => {
        try {
            const maxTouchPoints = navigator.maxTouchPoints || 0;
            if (maxTouchPoints > 0 && !observedTouch && observedMouse) {
                FraudDetector.addRisk(FraudDetector.config.touchMismatchPoints, "Device reports touch capability but only mouse observed — possible remote session or accessibility tool");
            }
        } catch (e) { }
    }, 5000);
})();

// -------------------------
// 10) Overlay / hidden iframe / clickjacking detection
// -------------------------
(function iframeOverlayCheck() {
    try {
        // 10a: Are we in an iframe? If so, this itself can be suspicious for transfer flows.
        if (window.top !== window.self) {
            FraudDetector.addRisk(FraudDetector.config.hiddenIframePoints, "Page is inside an iframe (possible embed / clickjacking)");
        }

        // 10b: detect elements covering viewport but hidden/transparent (overlay)
        function scanForOverlay() {
            try {
                const els = Array.from(document.querySelectorAll('body *'));
                for (let i = 0; i < els.length; i++) {
                    const el = els[i];
                    const style = window.getComputedStyle(el);
                    if (!style) continue;
                    if (style.visibility === 'hidden' || style.display === 'none') continue;

                    // bounding rect
                    const r = el.getBoundingClientRect();
                    const area = r.width * r.height;
                    const vw = Math.max(document.documentElement.clientWidth || 0, window.innerWidth || 0);
                    const vh = Math.max(document.documentElement.clientHeight || 0, window.innerHeight || 0);
                    const viewportArea = vw * vh;

                    // if element covers most of viewport but is transparent or pointer-events none -> suspicious overlay/iframe
                    if (area > 0.7 * viewportArea) {
                        const opacity = parseFloat(style.opacity || '1');
                        const pointer = style.pointerEvents || 'auto';
                        if (opacity < 0.15 || pointer === 'none' || el.tagName.toLowerCase() === 'iframe') {
                            FraudDetector.addRisk(FraudDetector.config.overlayIframePoints, "Large overlay or hidden iframe covering viewport — possible screen overlay or clickjacking");
                            break;
                        }
                    }
                }
            } catch (e) { }
        }

        setInterval(scanForOverlay, 5000);
    } catch (e) { }
})();

// -------------------------
// 11) Screen-recording suspicion heuristics
// -------------------------
(function screenRecordingHeuristics() {
    // We CANNOT detect third-party screen recorders. But some heuristics:
    // - document.visibilityState changes frequently while user interacting
    // - sudden changes to devicePixelRatio (remote resizing)
    // - calling getDisplayMedia from within page (if used) obviously indicates disclosure

    let lastVisibilityChange = performance.now();
    let visChanges = 0;
    document.addEventListener('visibilitychange', () => {
        visChanges++;
        const now = performance.now();
        // frequent changes within short window
        if (now - lastVisibilityChange < 2000) {
            // likely switching apps or a recording tool toggling
            FraudDetector.addRisk(FraudDetector.config.screenRecordingSuspectPoints, "Frequent visibility changes — possible screen capture or remote session");
        }
        lastVisibilityChange = now;
    });

    // devicePixelRatio change
    let lastDpr = window.devicePixelRatio;
    setInterval(() => {
        try {
            const dpr = window.devicePixelRatio;
            if (Math.abs(dpr - lastDpr) > 0.2) {
                FraudDetector.addRisk(6, "Device pixel ratio changed abruptly — possible remote resize or virtual display");
            }
            lastDpr = dpr;
        } catch (e) { }
    }, 2000);

    // if the page itself calls getDisplayMedia (e.g., site offers 'share screen'), the site can detect it;
    // we monitor if any MediaStream is a display stream in use on the page
    (function monitorDisplayStreams() {
        const origGet = navigator.mediaDevices && navigator.mediaDevices.getDisplayMedia;
        if (!origGet) return;
        // we do not override it; instead, sites themselves can call it legitimately. If you want to detect usage, you can instrument calls.
        // leaving note for integrators.
    })();
})();

// -------------------------
// 12) Hidden iframe attack detection (mutation-based)
// -------------------------
(function detectHiddenIframes() {
    const observer = new MutationObserver((mutations) => {
        mutations.forEach(m => {
            m.addedNodes && m.addedNodes.forEach(node => {
                try {
                    if (node.nodeType === 1 && node.tagName && node.tagName.toLowerCase() === 'iframe') {
                        const style = window.getComputedStyle(node);
                        const r = node.getBoundingClientRect();
                        if (!style) return;
                        if (style.visibility === 'hidden' || style.display === 'none' || r.width === 0 || r.height === 0) {
                            FraudDetector.addRisk(FraudDetector.config.hiddenIframePoints, "Hidden iframe added to DOM — possible clickjacking / injection");
                        }
                        // if iframe has sandbox or src from odd origin it's suspicious (best-effort)
                        const src = node.getAttribute('src') || '';
                        if (src && !src.startsWith(window.location.origin) && src.startsWith('http')) {
                            FraudDetector.addRisk(6, "Cross-origin iframe added dynamically");
                        }
                    }
                } catch (e) { }
            });
        });
    });

    observer.observe(document.documentElement || document.body, { childList: true, subtree: true });
})();

// -------------------------
// 13) Hidden focus/caret & no cursor jitter (accessibility exploits)
// -------------------------
(function caretJitter() {
    // if user types but caret doesn't move or there's no selectionchange events, that can be suspicious.
    let selectionEvents = 0;
    document.addEventListener('selectionchange', () => selectionEvents++);
    setInterval(() => {
        if (selectionEvents === 0 && lastKeyTime !== 0) {
            // user typed but no selection events -> maybe programmatic injection or remote
            FraudDetector.addRisk(4, "Typing detected without selection/caret movement events");
        }
        selectionEvents = 0;
    }, 10000);
})();

// -------------------------
// 14) Suspicious behavior aggregator (periodic)
// -------------------------
setInterval(() => {
    try {
        // If many different signals exist we boost score slightly to prioritize review
        const uniqueReasons = new Set(FraudDetector.reasons.map(r => r.reason));
        if (uniqueReasons.size >= 5) {
            // add small booster (but not repeatedly)
            const lastBoost = FraudDetector.reasons.find(r => r.reason && r.reason.startsWith('[BOOST]'));
            if (!lastBoost) {
                FraudDetector.addRisk(6, "[BOOST] Multiple distinct suspicious signals observed");
            }
        }
    } catch (e) { }
}, 15000);

// -------------------------
// 15) Helpful utility: stop all detection (for tests)
// -------------------------
FraudDetector.stopAll = function () {
    // NOTE: For brevity we won't fully remove all listeners, but integrators can reload page for true stop.
    FraudDetector.addRisk(0, "stopAll called - not fully implemented");
    console.warn("FraudDetector.stopAll() called - this method is a placeholder (reload page to fully stop in this build).");
};

// Attach default sensitive fields container if not set (try common selectors)
(function autoSetSensitiveFields() {
    const defaults = ['input[type="password"]', 'input[name*="account"]', 'input[name*="iban"]', 'input[name*="ssn"]', 'input[name*="card"]', 'input[id*="iban"]', 'input[id*="account"]'];
    FraudDetector.setSensitiveFields(defaults);
})();

// Final: quick console summary so integrators see it loaded
try {
    console.info("FraudDetector loaded. Current score:", FraudDetector.getScore());
    console.info("Call FraudDetector.onScoreChange(cb) to receive updates. Optional: FraudDetector.requestMicrophoneCheck()");
} catch (e) { }
