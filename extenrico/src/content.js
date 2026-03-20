// src/content.js
console.log('Local AI Reader content script loaded');

// Auto-dismiss cookie popups on load
setTimeout(dismissCookiePopups, 1500);

function dismissCookiePopups() {
    // Common cookie consent button selectors and text patterns
    const selectors = [
        // By ID (popular frameworks)
        '#onetrust-accept-btn-handler',
        '#CybotCookiebotDialogBodyLevelButtonLevelOptinAllowAll',
        '#didomi-notice-agree-button',
        '#cookie-accept',
        '#accept-cookies',
        '#acceptCookies',
        '#cookie_accept',
        '#gdpr-accept',
        '.cookie-accept',
        '.accept-cookies',
        // Google consent
        'button[aria-label="Accept all"]',
        'button[aria-label="Tout accepter"]',
        'button[aria-label="Alle akzeptieren"]',
        // Generic consent frameworks
        '[data-cookiefirst-action="accept"]',
        '[data-cc="accept"]',
        '.cc-accept',
        '.cc-allow',
        '.js-cookie-consent-agree',
    ];

    // Try selectors first
    for (const sel of selectors) {
        const btn = document.querySelector(sel);
        if (btn && btn.offsetParent !== null) {
            btn.click();
            console.log('[Agent] Auto-dismissed cookie popup via selector:', sel);
            return true;
        }
    }

    // Fallback: find buttons by text content
    const cookieTexts = [
        'accept all', 'accept cookies', 'i agree', 'agree', 'got it',
        'ok', 'allow all', 'allow cookies', 'consent',
        'tout accepter', 'accepter', "j'accepte", 'autoriser',
        'alle akzeptieren', 'akzeptieren', 'zustimmen',
        'aceptar todo', 'aceptar'
    ];

    const buttons = document.querySelectorAll('button, a[role="button"], [role="button"], input[type="button"], input[type="submit"]');
    for (const btn of buttons) {
        const text = (btn.innerText || btn.value || '').trim().toLowerCase();
        if (text && cookieTexts.some(t => text === t || text.startsWith(t))) {
            if (btn.offsetParent !== null) {
                btn.click();
                console.log('[Agent] Auto-dismissed cookie popup via text:', text);
                return true;
            }
        }
    }
    return false;
}

// Listen for messages from the background script or popup
chrome.runtime.onMessage.addListener((request, sender, sendResponse) => {
    if (request.action === 'extractContent') {
        // Try dismissing cookies before reading content
        dismissCookiePopups();
        extractContent().then(sendResponse);
        return true;
    }
    if (request.action === 'dismissCookies') {
        const result = dismissCookiePopups();
        sendResponse({ dismissed: result });
        return true;
    }
    if (request.action === 'scanInteractive') {
        const elements = scanForInteractiveElements();
        sendResponse({ elements });
        return true;
    }
    if (request.action === 'interact') {
        handleInteraction(request).then(sendResponse);
        return true;
    }
    if (request.action === 'readElement') {
        const content = readSpecificElement(request.selector);
        sendResponse({ content });
        return true;
    }
});

let interactiveElementsCache = [];

function scanForInteractiveElements() {
    interactiveElementsCache = [];
    const query = 'a[href], button, input, textarea, [role="button"]';
    const elements = document.querySelectorAll(query);
    const results = [];

    let idCounter = 1;

    elements.forEach(el => {
        // Simple visibility check
        if (el.offsetParent === null) return;

        // Generate or reuse ID
        let agentId = el.getAttribute('data-agent-id');
        if (!agentId) {
            agentId = `el-${idCounter++}`;
            el.setAttribute('data-agent-id', agentId);
        }

        const info = {
            id: agentId,
            tag: el.tagName.toLowerCase(),
            text: (el.innerText || el.value || el.placeholder || el.getAttribute('aria-label') || '').substring(0, 50).replace(/\s+/g, ' ').trim(),
            type: el.type || null,
            href: el.href || null,
            attributes: {
                ariaLabel: el.getAttribute('aria-label'),
                role: el.getAttribute('role'),
                title: el.getAttribute('title')
            }
        };

        // Enrich text for inputs to help agent distinguish
        if (info.tag === 'input' && !info.text) {
            if (info.type === 'submit' || info.type === 'button') {
                info.text = `[BUTTON: ${el.value || 'Submit'}]`;
            } else {
                info.text = `[INPUT: ${info.type} - ${el.placeholder || info.id}]`;
            }
        }

        // Filter out empty/useless elements to reduce noise
        if (!info.text && !info.href && info.tag !== 'input') return;

        results.push(info);
    });

    return results.slice(0, 100); // Limit to avoid context overflow
}

async function handleInteraction(request) {
    try {
        const el = document.querySelector(`[data-agent-id="${request.id}"]`);
        if (!el) return { status: 'error', message: 'Element not found' };

        if (request.type === 'click') {
            el.click();
            // Also try dispatching click event for robustness
            const event = new MouseEvent('click', {
                view: window,
                bubbles: true,
                cancelable: true
            });
            el.dispatchEvent(event);
            return { status: 'ok', message: 'Clicked' };

        } else if (request.type === 'type') {
            el.value = request.value;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.dispatchEvent(new Event('change', { bubbles: true }));

            // Dispatch Enter key to simulate submission
            const enterEvent = new KeyboardEvent('keydown', {
                bubbles: true,
                cancelable: true,
                key: 'Enter',
                code: 'Enter',
                keyCode: 13,
                which: 13
            });
            el.dispatchEvent(enterEvent);

            return { status: 'ok', message: 'Typed & Enter Pressed' };
        }
        return { status: 'error', message: 'Unknown interaction type' };
    } catch (e) {
        return { status: 'error', message: e.toString() };
    }
}

function readSpecificElement(selector) {
    try {
        // If it looks like an agent ID
        if (selector.startsWith('el-')) {
            const el = document.querySelector(`[data-agent-id="${selector}"]`);
            return el ? el.innerText : 'Element not found';
        }
        const el = document.querySelector(selector);
        return el ? el.innerText : 'Element not found';
    } catch (e) {
        return 'Error reading element: ' + e.toString();
    }
}

async function extractContent() {
    try {
        const { Readability } = await import(chrome.runtime.getURL('src/lib/parser.js'));
        const { Adapters } = await import(chrome.runtime.getURL('src/lib/adapters.js'));

        // Scan for interaction first so IDs are present if we want to correlate later
        const interactive = scanForInteractiveElements();

        // Clone the document to avoid modifying the active page during parsing
        // Note: data-agent-id attributes should be preserved in clone
        const documentClone = document.cloneNode(true);
        const Adapter = Adapters.getAdapter(window.location.href);

        let article = null;

        if (Adapter) {
            // ... existing adapter logic ...
            const adapterResult = Adapter.parse(documentClone);
            if (adapterResult) {
                const reader = new Readability(documentClone);
                const markdown = reader._convertToMarkdown(adapterResult.content);
                article = {
                    title: adapterResult.title,
                    content: adapterResult.content.innerHTML,
                    textContent: adapterResult.content.innerText,
                    markdown: markdown,
                    interactive: interactive // Include interactive elements in result
                };
            }
        }

        if (!article) {
            const reader = new Readability(documentClone);
            article = reader.parse();
            if (article) {
                article.interactive = interactive;
            }
        }

        return article;
    } catch (error) {
        console.error('Extraction error:', error);
        return { error: error.message };
    }
}
