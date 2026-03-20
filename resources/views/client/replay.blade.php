<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Session Replay - {{ $client->shop_domain }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/rrweb-player@latest/dist/style.css" />
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('client.dashboard') }}">
                🎥 Session Recordings
            </a>
            <div class="d-flex align-items-center text-white">
                <a href="{{ route('client.dashboard') }}" class="btn btn-outline-light btn-sm me-3">
                    ← Back to Dashboard
                </a>
                <span>{{ $client->name }}</span>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="card mb-3">
            <div class="card-body">
                <h5>Session Details</h5>
                <div class="row">
                    <div class="col-md-3">
                        <strong>Session ID:</strong> <code>{{ $recording->session_id }}</code>
                    </div>
                    <div class="col-md-3">
                        <strong>Duration:</strong>
                        {{ $recording->duration ? gmdate("H:i:s", $recording->duration) : 'N/A' }}
                    </div>
                    <div class="col-md-3">
                        <strong>Device:</strong> {{ ucfirst($recording->device_type ?? 'unknown') }}
                    </div>
                    <div class="col-md-3">
                        <strong>Country:</strong> {{ $recording->country ?? 'Unknown' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-0">
                <div id="replay" style="width: 100%; height: 80vh; border: 1px solid #ccc;"></div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/rrweb-player@latest/dist/index.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Use raw JSON injected directly to avoid double decoding/encoding
            let events = {!! $eventsJson ?? '[]' !!};

            const proxyBase = "{{ route('client.proxy') }}?url=";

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
                if (Object.prototype.hasOwnProperty.call(node, 'textContent')) {
                    if (node.textContent === null || node.textContent === 'null') {
                        node.textContent = '';
                    }
                }
                if (node.attributes) {
                    if (node.attributes.href) node.attributes.href = transformUrl(node.attributes.href);
                    if (node.attributes.src) node.attributes.src = transformUrl(node.attributes.src);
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
                events.forEach(e => {
                    if (e.type === 2) {
                        traverse(e.data.node);
                    } else if (e.type === 3 && e.data.adds) {
                        e.data.adds.forEach(add => traverse(add.node));
                    }
                });

                // Robust Dimension Detection
                let width = 1024;
                let height = 768;
                const metaEvent = events.find(e => e.type === 4);
                if (metaEvent) {
                    width = metaEvent.data.width;
                    height = metaEvent.data.height;
                }

                const container = document.getElementById('replay');
                container.style.width = '100%';
                // Initial height, will be adjusted by fitPlayer
                container.style.height = '600px';
                container.style.backgroundColor = '#f0f0f0';
                container.style.overflow = 'hidden';
                container.style.position = 'relative';

                console.log(`[REPLAY] Init ${width}x${height}`);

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
                            insertStyleRules: [
                                '.replayer-wrapper { visibility: visible !important; opacity: 1 !important; transform-origin: top left !important; }',
                                'iframe { visibility: visible !important; opacity: 1 !important; }'
                            ],
                        },
                    },
                });

                // Improved Layout Scaling (Matches Admin Replay Logic)
                function fitPlayer() {
                    const playerWrapper = container.querySelector('.replayer-wrapper');
                    if (!playerWrapper) return;

                    const containerWidth = container.clientWidth;
                    if (containerWidth === 0) return;

                    // Calculate scale to fit width
                    const scale = containerWidth / width;

                    // Apply Transform
                    playerWrapper.style.transformOrigin = 'top left';
                    playerWrapper.style.transform = `scale(${scale})`;

                    // Force explicit dimensions on the wrapper to render content correctly at original size
                    playerWrapper.style.width = `${width}px`;
                    playerWrapper.style.height = `${height}px`;

                    // Adjust Container Height to match scaled height
                    const scaledHeight = height * scale;
                    container.style.height = `${scaledHeight}px`;
                }

                // Wait for player to mount and observe resizing
                const checkExist = setInterval(function () {
                    if (document.querySelector('.replayer-wrapper')) {
                        fitPlayer();
                        clearInterval(checkExist);

                        const resizeObserver = new ResizeObserver(() => {
                            fitPlayer();
                        });
                        resizeObserver.observe(container);
                        window.addEventListener('resize', fitPlayer);
                    }
                }, 100);

            } else {
                console.error('No events found for this session.');
                document.getElementById('replay').innerHTML = '<div class="d-flex justify-content-center align-items-center h-100 p-5"><div class="alert alert-warning"><h3>No recording data available</h3><p>This session has no recorded events.</p></div></div>';
            }
        });
    </script>

</body>

</html>