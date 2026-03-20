@extends('layouts.app')

@section('content')
    <div class="container-fluid py-4">


        <div class="">
            <div class="">
                <div id="replay" style="width: 100%; height: 80vh; border: 1px solid #ccc;"></div>
            </div>
        </div>
    </div>

@endsection

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/rrweb-player@latest/dist/style.css" />
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/rrweb-player@latest/dist/index.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // Use raw JSON injected directly to avoid double decoding/encoding
            let events = {!! $eventsJson !!};

            const proxyBase = "{{ route('admin.visits.proxy') }}?url=";
            function transformUrl(url) {
                if (!url) return url;
                if (url.startsWith('//')) url = 'https:' + url;
                if (!url.startsWith('http')) return url;

                if (url.includes('happymo.ch') || url.includes('cdn.shopify.com')) {
                    const newUrl = proxyBase + encodeURIComponent(url);
                    // console.log('Proxying:', url, '->', newUrl);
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

            console.log('Starting event traversal...');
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
                console.log('Event traversal complete.');

                // Find meta event for dimensions
                const metaEvent = events.find(e => e.type === 4);
                const width = metaEvent ? metaEvent.data.width : 1024;
                const height = metaEvent ? metaEvent.data.height : 768;

                // Adjust container to fit content properly
                const container = document.getElementById('replay');
                container.style.width = '100%';
                container.style.height = '600px'; // Initial height
                container.style.overflow = 'hidden'; // Prevent scrollbars on container
                container.style.position = 'relative';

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
                                '* { opacity: 1 !important; visibility: visible !important; display: block !important; }',
                                'iframe { display: block !important; visibility: visible !important; }',
                                '.replayer-wrapper { transform-origin: top left !important; }'
                            ],
                        },
                    },
                });

                // Improved Layout Scaling (Matches Client Dashboard Logic)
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
                document.getElementById('replay').innerHTML = '<div class="d-flex justify-content-center align-items-center h-100"><h3>No recording data available</h3></div>';
            }
        });
    </script>
@endpush