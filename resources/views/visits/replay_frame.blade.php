<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Replay</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/rrweb-player@latest/dist/style.css" />
    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            height: 100%;
            width: 100%;
            overflow: hidden;
            background: #000;
        }

        #replay {
            width: 100vw;
            height: 100vh;
        }
    </style>
</head>

<body>

    <div id="replay"></div>

    <script src="https://cdn.jsdelivr.net/npm/rrweb-player@latest/dist/index.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Use raw JSON injected directly to avoid double decoding/encoding
            let events = {!! $eventsJson !!};

            const proxyBase = "{{ route('internal.recorder.proxy') }}?token={{ request('token') }}&url=";

            function transformUrl(url) {
                if (!url) return url;
                if (url.startsWith('//')) url = 'https:' + url;
                if (!url.startsWith('http')) return url;

                if (url.includes('happymo.ch') || url.includes('cdn.shopify.com')) {
                    const newUrl = proxyBase + encodeURIComponent(url);
                    return newUrl;
                }
                return url;
            }

            function traverse(node) {
                if (!node) return;

                // Sanitize textContent
                if (Object.prototype.hasOwnProperty.call(node, 'textContent')) {
                    if (node.textContent === null || node.textContent === 'null') {
                        node.textContent = '';
                    }
                }

                if (node.attributes) {
                    // URL Proxying
                    if (node.attributes.href) node.attributes.href = transformUrl(node.attributes.href);
                    if (node.attributes.src) node.attributes.src = transformUrl(node.attributes.src);

                    // Sanitize attributes
                    for (const key in node.attributes) {
                        if (node.attributes[key] === null || node.attributes[key] === 'null') {
                            node.attributes[key] = '';
                        }
                    }
                }

                if (node.childNodes) {
                    node.childNodes.forEach(traverse);
                }
            }

            if (events && events.length > 0) {
                // Apply proxy and sanitization to events
                events.forEach(e => {
                    if (e.type === 2) { // Snapshot
                        traverse(e.data.node);
                    } else if (e.type === 3) { // Mutation
                        if (e.data.adds) {
                            e.data.adds.forEach(add => traverse(add.node));
                        }
                    }
                });

                // Find meta event for dimensions
                const metaEvent = events.find(e => e.type === 4);
                const width = metaEvent ? metaEvent.data.width : 1024;
                const height = metaEvent ? metaEvent.data.height : 768;

                console.log(`[REPLAY SETUP] Meta Width: ${width}, Height: ${height}`);

                const container = document.getElementById('replay');
                
                // Force container reset
                container.style.position = 'relative'; 
                container.style.width = '100%';
                container.style.height = '100%';
                container.style.overflow = 'hidden';

                try {
                    console.log('[REPLAY SETUP] Initializing rrwebPlayer...');
                    window.replayer = new rrwebPlayer({
                        target: container,
                        props: {
                            events: events,
                            width: width,
                            height: height,
                            autoPlay: true,
                            replayer: {
                                mouseTail: false,
                                loadTimeout: 5000,
                                debug: true,
                                insertStyleRules: [ 
                                    '.replayer-wrapper { visibility: visible !important; opacity: 1 !important; transform-origin: top left !important; }',
                                    'iframe { visibility: visible !important; opacity: 1 !important; }'
                                ],
                            },
                        },
                    });
                } catch (e) {
                    console.error('[REPLAY FATAL] rrwebPlayer init failed:', e);
                }

                // robust scaling
                // --- ENHANCED LAYOUT ENFORCEMENT ---
                // We use requestAnimationFrame for smooth, continuous updates 
                // and a MutationObserver to fight back against rrweb's inline style changes.

                function enforceLayout() {
                    const playerRoot = document.querySelector('.rr-player');
                    if (!playerRoot) {
                        requestAnimationFrame(enforceLayout);
                        return;
                    }

                    // 1. Force Root Centering & Scaling
                    const internalWrapper = playerRoot.querySelector('.replayer-wrapper');
                    const wrapperWidth = internalWrapper ? internalWrapper.offsetWidth : width; 
                    const wrapperHeight = internalWrapper ? internalWrapper.offsetHeight : height;

                    // Calculate scale to fit window
                    const scaleX = window.innerWidth / wrapperWidth;
                    const scaleY = window.innerHeight / wrapperHeight;
                    let scale = Math.min(scaleX, scaleY);

                    // Cap scale to prevent huge blowups on desktop if needed, or allow full fill
                    // scale = Math.min(scale, 1.5); 

                    const scaledWidth = wrapperWidth * scale;
                    const scaledHeight = wrapperHeight * scale;

                    const offsetX = (window.innerWidth - scaledWidth) / 2;
                    const offsetY = (window.innerHeight - scaledHeight) / 2;

                    playerRoot.style.transformOrigin = 'top left';
                    playerRoot.style.transform = `matrix(${scale}, 0, 0, ${scale}, 0, 0)`;
                    playerRoot.style.position = 'absolute';
                    playerRoot.style.left = `${offsetX}px`;
                    playerRoot.style.top = `${offsetY}px`;
                    playerRoot.style.width = `${wrapperWidth}px`;
                    playerRoot.style.height = `${wrapperHeight}px`;

                    // 2. Force Internal Wrapper to fill Root (0,0)
                    if(internalWrapper) {
                        // We set these properties directly every frame to ensure they stick
                        // independent of any MutationObserver delays.
                         const important = 'important';
                        internalWrapper.style.setProperty('top', '0px', important);
                        internalWrapper.style.setProperty('left', '0px', important);
                        internalWrapper.style.setProperty('position', 'absolute', important);
                        internalWrapper.style.setProperty('transform', 'none', important);
                        internalWrapper.style.setProperty('width', '100%', important);
                        internalWrapper.style.setProperty('height', '100%', important);
                        internalWrapper.style.setProperty('margin', '0', important);
                    }
                    
                    requestAnimationFrame(enforceLayout);
                }

                // Start the loop
                requestAnimationFrame(enforceLayout);

                // 3. MutationObserver as a backup to catch attribute changes immediately
                const observer = new MutationObserver((mutations) => {
                    for(const mutation of mutations) {
                        if (mutation.type === 'attributes' && mutation.attributeName === 'style') {
                             const target = mutation.target;
                             if (target.classList.contains('replayer-wrapper')) {
                                 // If rrweb tries to change style, we'll fix it in the next frame via enforceLayout
                                 // But we can also force it here if needed.
                                 if (target.style.top !== '0px' || target.style.left !== '0px') {
                                     // The requestAnimationFrame loop handles this generally, 
                                     // but this observer catches it instantly.
                                     target.style.setProperty('top', '0px', 'important');
                                     target.style.setProperty('left', '0px', 'important');
                                     target.style.setProperty('transform', 'none', 'important');
                                 }
                             }
                        }
                    }
                });

                // Observe the document body for subtree changes to catch when .replayer-wrapper is created
                observer.observe(document.body, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['style']
                });
                
                window.addEventListener('resize', enforceLayout);

                // Check if replayer throws errors
                window.onerror = function (msg, url, line) {
                    console.log(`[PAGE ERROR] ${msg} at ${line}`);
                };
            } else {
                document.getElementById('replay').innerHTML = '<h3 style="color:white;text-align:center;">No recording data available</h3>';
            }
        });
    </script>
</body>

</html>