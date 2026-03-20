@extends('layouts.editor')

@section('title', text('flow_view_title') . ' - ' . $website->name)

@section('topbar')
    @include('builder.partials.navbar', ['active' => 'flow', 'website' => $website])
    <div class="position-absolute" style="bottom: 20px; right: 20px; z-index: 100;">
        <div class="btn-group-vertical shadow-sm bg-white rounded" style="display:flex">
            <button class="btn btn-light btn-sm border-bottom" onclick="zoomIn()" title="{{ text('zoom_in') }}"><i
                    class="bi bi-plus-lg"></i></button>
            <button class="btn btn-light btn-sm border-bottom" onclick="zoomReset()" title="{{ text('zoom_reset') }}">100%</button>
            <button class="btn btn-light btn-sm" onclick="zoomOut()" title="{{ text('zoom_out') }}"><i class="bi bi-dash-lg"></i></button>
        </div>
    </div>
    <div class="d-flex align-items-center ml-auto">
        {{-- Draw Tool --}}
        <button class="btn btn-sm btn-outline-secondary mr-2" id="btn-draw-mode" onclick="toggleDrawMode()"
            title="{{ text('draw_mode_title') }}">
            <i class="bi bi-bounding-box-circles"></i> {{ text('btn_draw') }}
        </button>

        {{-- Sidebar Toggle --}}
        <button class="btn btn-sm btn-outline-secondary mr-3" onclick="toggleSidebar()" title="{{ text('toggle_sidebar') }}">
            <i class="bi bi-layout-sidebar"></i>
        </button>

        {{-- Undo/Redo --}}
        <div class="btn-group btn-group-sm mr-3" style="display: flex;">
            <button class="btn btn-sm btn-outline-secondary" hx-post="{{ route('builder.undo', $website->id) }}"
                hx-target="#flow-canvas" title="{{ text('btn_undo') }}"><i class="bi bi-arrow-counterclockwise"></i></button>
            <button class="btn btn-sm btn-outline-secondary" hx-post="{{ route('builder.redo', $website->id) }}"
                hx-target="#flow-canvas" title="{{ text('btn_redo') }}"><i class="bi bi-arrow-clockwise"></i></button>
        </div>

        {{-- Export --}}
        <form action="{{ route('static.export') }}" method="POST" class="d-inline-block mr-2">
            @csrf
            <input type="hidden" name="website_id" value="{{ $website->id }}">
            <button type="submit" class="btn btn-sm btn-outline-dark" title="{{ text('btn_export') }}">
                <i class="bi bi-download"></i>
            </button>
        </form>

        {{-- Save --}}
        <button class="btn btn-sm btn-primary" hx-post="{{ route('builder.save', $website->id) }}" hx-trigger="click"
            hx-vals='{"_token": "{{ csrf_token() }}"}' hx-target="#save-indicator" hx-swap="outerHTML">
            {{ text('btn_save') }} <span id="save-indicator" class="htmx-indicator spinner-border spinner-border-sm ml-1"
                role="status"></span>
        </button>
    </div>
@endsection

@section('canvas')
    <style>
        /* Only show settings when needed (Flow View) */

        /* Custom styles for Flow View Sidebar Tabs */
        .nav-tabs .nav-link {
            font-size: 0.85rem;
            padding: 0.5rem 0.75rem;
        }

        /* Page Controls Hover */
        .page-card .page-controls {
            opacity: 0;
            transition: opacity 0.2s;
        }

        .page-card:hover .page-controls {
            opacity: 1;
        }

        .page-card.selected-page {
            border: 2px solid #007bff !important;
        }

        /* Draw Tool Cursor */
        .draw-mode #flow-canvas {
            cursor: crosshair !important;
        }

        .draw-box {
            position: absolute;
            border: 2px dashed #007bff;
            background: rgba(0, 123, 255, 0.1);
            pointer-events: none;
            z-index: 100;
        }
    </style>
    <div class="d-flex flex-column h-100 overflow-hidden position-relative" style="background-color: #f0f2f5;">
        {{-- Controls --}}


        {{-- Infinite Canvas --}}
        <div id="flow-canvas" class="flex-grow-1 position-relative"
            style="overflow: hidden; cursor: grab; width: 100%; height: 100%;background-image: radial-gradient(#ccc 1px, transparent 1px); background-size: 20px 20px;">

            {{-- SVG Layer for Connections --}}
            <svg id="connections-layer" class="position-absolute w-100 h-100"
                style="top: 0; left: 0; pointer-events: none; z-index: 0;"></svg>

            {{-- Pages Container (Draggable) --}}
            <div id="pages-container" class="position-absolute w-100 h-100"
                style="top: 0; left: 0; transform-origin: top left;">

                {{-- SVG Layer for Connections --}}
                {{-- SVG needs to be HUGE or dynamically sized? In transform model, it just needs to cover content.
                For simplicity, we keep the JS logic adding lines inside here. --}}

                @foreach($pages as $index => $page)
                    @php
                        $pageWidth = 400; // Scaled down width

                        // Calculate initial positions (Grid fallback or Persisted)
                        if (isset($page->x_pos) && isset($page->y_pos)) {
                            $left = $page->x_pos;
                            $top = $page->y_pos;
                        } else {
                            $col = $index % 3;
                            $row = floor($index / 3);
                            $gap = 100;
                            $left = 100 + ($col * ($pageWidth + $gap));
                            $top = 100 + ($row * (600 + $gap));
                        }
                    @endphp
                    <div class="card page-card shadow-sm position-absolute border-0" id="page-{{ $page->id }}"
                        data-page-id="{{ $page->id }}" data-slug="{{ $page->slug }}"
                        style="width: {{ $pageWidth }}px; left: {{ $left }}px; top: {{ $top }}px; z-index: 10; transition: box-shadow 0.2s;">

                        <div class="card-header py-2 px-3 bg-white border-bottom d-flex justify-content-between align-items-center handle"
                            style="cursor: move;">
                            <div class="d-flex align-items-center overflow-hidden">
                                <span class="font-weight-bold text-truncate mr-2" style="max-width: 150px;"
                                    title="{{ $page->name }}">{{ $page->name }}</span>
                            </div>
                            <div class="page-controls d-flex">
                                <button class="btn btn-xs text-muted p-1 mr-1"
                                    onclick="openPageSettings('{{ $page->id }}', '{{ $page->name }}', '{{ $page->slug }}', '{{ $page->meta['title'] ?? '' }}', '{{ $page->meta['description'] ?? '' }}')"
                                    title="{{ text('btn_settings') }}">
                                    <i class="bi bi-gear"></i>
                                </button>
                                <button class="btn btn-xs text-danger p-1" onclick="deletePage('{{ $page->id }}')"
                                    title="{{ text('btn_delete_page') }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </div>

                        {{-- Page Content (Mini Canvas) --}}
                        <div class="card-body p-0 bg-white"
                            style="height: 500px; overflow-y: auto; overflow-x: hidden; position: relative;">
                            {{-- Dropzone for adding blocks to existing pages --}}
                            <div class="flow-page-content p-2 builder-dropzone" id="canvas-container-{{ $page->id }}"
                                data-page-id="{{ $page->id }}" style="min-height: 100%;">
                                @php
                                    $blocks = $page->content ?? [];
                                @endphp
                                @if(count($blocks) > 0)
                                    @foreach($blocks as $block)
                                        @php
                                            $componentTypes = ['video', 'audio', 'heading', 'text', 'paragraph', 'button', 'image', 'container', 'card', 'grid', 'grid-2', 'table', 'tabs', 'accordion', 'progress-bar', 'pricing-table', 'testimonials', 'faq'];
                                            $useComponentRenderer = in_array($block['type'], $componentTypes);
                                        @endphp

                                        @if($useComponentRenderer)
                                            @include('builder.partials.component-renderer', [
                                                'block' => $block, 
                                                'website' => $website, 
                                                'pageId' => $page->id,
                                                'deleteAction' => "deleteFlowBlock(event, '{$block['id']}', '{$page->id}')"
                                            ])
                                        @else
                                            @include('builder.partials.block', [
                                                'block' => $block, 
                                                'website' => $website, 
                                                'pageId' => $page->id,
                                                'deleteAction' => "deleteFlowBlock(event, '{$block['id']}', '{$page->id}')"
                                            ])
                                        @endif
                                    @endforeach
                                @else
                                    <div class="text-center py-5 text-muted empty-state-placeholder">
                                        <p class="small">{{ text('page_empty') }}</p>
                                    </div>
                                @endif
                            </div>

                            {{-- Hidden list of links for connections --}}
                            <div class="d-none page-links">
                                @if(isset($page->content))
                                    @php
                                        $jsonContent = json_encode($page->content);
                                    @endphp
                                    @foreach($pages as $targetPage)
                                        @if($targetPage->id !== $page->id && (str_contains($jsonContent, '"' . $targetPage->slug . '"') || str_contains($jsonContent, '/' . $targetPage->slug)))
                                            <span data-target-slug="{{ $targetPage->slug }}" data-target-id="{{ $targetPage->id }}"></span>
                                        @endif
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Page Settings Modal --}}
    <div class="modal fade" id="pageSettingsModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ text('modal_page_settings_title') }}</h5>
                    <button type="button" class="close" onclick="closePageSettings()" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="pageSettingsForm">
                        <input type="hidden" name="page_id" id="settingsPageId">
                        <div class="form-group">
                            <label>{{ text('label_page_name') }}</label>
                            <input type="text" class="form-control" name="name" id="settingsPageName" required>
                        </div>
                        <div class="form-group">
                            <label>{{ text('label_page_slug') }}</label>
                            <input type="text" class="form-control" name="slug" id="settingsPageSlug"
                                placeholder="{{ text('placeholder_auto_generated') }}">
                        </div>
                        <hr>
                        <h6>{{ text('section_seo_settings') }}</h6>
                        <div class="form-group">
                            <label>{{ text('label_seo_title') }}</label>
                            <input type="text" class="form-control" name="seo_title" id="settingsSeoTitle">
                        </div>
                        <div class="form-group">
                            <label>{{ text('label_seo_description') }}</label>
                            <textarea class="form-control" name="seo_description" id="settingsSeoDescription"
                                rows="3"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closePageSettings()">{{ text('btn_close') }}</button>
                    <button type="button" class="btn btn-primary" onclick="savePageSettings()">{{ text('btn_save_changes') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Zoom/Pan State
        let scale = 1;
        let panX = 0;
        let panY = 0;
        const container = document.getElementById('pages-container');
        const STORAGE_KEY = 'flow_view_state_{{ $website->id }}';

        // Draw Tool State
        let isDrawMode = false;
        let isDrawing = false;
        let drawStartX, drawStartY;
        let drawBoxEl = null;

        function toggleDrawMode() {
            isDrawMode = !isDrawMode;
            const btn = document.getElementById('btn-draw-mode');
            if (isDrawMode) {
                document.body.classList.add('draw-mode');
                if (btn) {
                    btn.classList.remove('btn-outline-secondary');
                    btn.classList.add('btn-primary');
                }
            } else {
                document.body.classList.remove('draw-mode');
                if (btn) {
                    btn.classList.add('btn-outline-secondary');
                    btn.classList.remove('btn-primary');
                }
            }
        }

        function updateTransform() {
            container.style.transform = `translate(${panX}px, ${panY}px) scale(${scale})`;
            saveState(); // Persist changes
            // Redraw connections after transform changes (zoom/pan)
            if (typeof redrawConnections === 'function') {
                redrawConnections();
            }
        }

        // Debounce save to avoid thrashing local storage
        let saveTimeout;
        function saveState() {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                const state = { scale, panX, panY };
                localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
            }, 500);
        }

        function loadState() {
            const saved = localStorage.getItem(STORAGE_KEY);
            if (saved) {
                try {
                    const state = JSON.parse(saved);
                    scale = state.scale || 1;
                    panX = state.panX || 0;
                    panY = state.panY || 0;
                    updateTransform();
                } catch (e) { console.error('Error loading state', e); centerView(); }
            } else {
                centerView();
            }
        }

        function centerView() {
            // Find center of all cards
            const cards = document.querySelectorAll('.page-card');
            if (cards.length === 0) return;

            let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
            cards.forEach(card => {
                const left = parseInt(card.style.left || 0);
                const top = parseInt(card.style.top || 0);
                const w = card.offsetWidth;
                const h = card.offsetHeight;

                minX = Math.min(minX, left);
                minY = Math.min(minY, top);
                maxX = Math.max(maxX, left + w);
                maxY = Math.max(maxY, top + h);
            });

            // Bounds of content
            const contentWidth = maxX - minX;
            const contentHeight = maxY - minY;
            const centerX = minX + contentWidth / 2;
            const centerY = minY + contentHeight / 2;

            // Viewport center
            const canvas = document.getElementById('flow-canvas');
            const viewW = canvas.offsetWidth;
            const viewH = canvas.offsetHeight;

            // Center the content's center in the viewport
            panX = (viewW / 2) - centerX;
            panY = (viewH / 2) - centerY;
            scale = 1; // Reset scale or calc fit? Let's default to 1 for readability.

            updateTransform();
        }

        function zoomIn() {
            zoomTo(scale * 1.2);
        }

        function zoomOut() {
            zoomTo(scale / 1.2);
        }

        function zoomReset() {
            centerView();
        }

        function zoomTo(newScale) {
            // Zoom towards center of screen
            const canvas = document.getElementById('flow-canvas');
            const rect = canvas.getBoundingClientRect();
            const cx = rect.width / 2;
            const cy = rect.height / 2;

            // Calculate world point under center
            const wx = (cx - panX) / scale;
            const wy = (cy - panY) / scale;

            scale = Math.max(0.1, Math.min(newScale, 5)); // Limits

            // Recalculate pan to keep world point under center
            panX = cx - wx * scale;
            panY = cy - wy * scale;

            updateTransform();
        }

        document.addEventListener('DOMContentLoaded', function () {
            const canvas = document.getElementById('flow-canvas');
            let isDragging = false;
            let startX, startY, startPanX, startPanY;

            // --- Canvas Drop Logic for New Pages ---
            canvas.addEventListener('dragover', (e) => {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'copy';
            });

            canvas.addEventListener('drop', (e) => {
                const template = e.dataTransfer.getData('items/template');
                if (template) {
                    e.preventDefault();
                    e.stopPropagation();

                    // Calculate world coordinates
                    const rect = canvas.getBoundingClientRect();
                    const mouseX = e.clientX - rect.left;
                    const mouseY = e.clientY - rect.top;
                    const worldX = (mouseX - panX) / scale;
                    const worldY = (mouseY - panY) / scale;

                    // Prompt for details
                    const name = prompt('{{ text('prompt_enter_page_name') }} "' + template + '"');
                    if (name) {
                        // Create Page
                        fetch('{{ route('builder.pages.store', $website->id) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                name: name,
                                template: template,
                                x: Math.round(worldX),
                                y: Math.round(worldY)
                            })
                        }).then(r => r.json()).then(data => {
                            if (data.success) {
                                window.location.reload(); // Simplest way to render new card
                            }
                        });
                    }
                }
            });

            // --- Pan Functionality (Transform based) ---
            canvas.addEventListener('mousedown', (e) => {
                // Determine if we are clicking on background or page
                if (e.target.closest('.page-card') || e.target.closest('.builder-block') || e.target.closest('.btn-group-vertical')) return;

                // Draw Mode Override
                if (isDrawMode) {
                    isDrawing = true;
                    // World Coordinates
                    const rect = canvas.getBoundingClientRect();
                    const mouseX = e.clientX - rect.left;
                    const mouseY = e.clientY - rect.top;
                    const wx = (mouseX - panX) / scale;
                    const wy = (mouseY - panY) / scale;

                    drawStartX = wx;
                    drawStartY = wy;

                    drawBoxEl = document.createElement('div');
                    drawBoxEl.className = 'draw-box';
                    drawBoxEl.style.left = mouseX + 'px';
                    drawBoxEl.style.top = mouseY + 'px';
                    // We draw in Screen Coords for visual smoothness, or World? Container is transformed.
                    // If we append to container, we use World Coords.
                    container.appendChild(drawBoxEl);
                    drawBoxEl.style.left = wx + 'px';
                    drawBoxEl.style.top = wy + 'px';
                    drawBoxEl.style.width = '0px';
                    drawBoxEl.style.height = '0px';

                    return; // Skip Pan
                }

                isDragging = true;
                canvas.style.cursor = 'grabbing';
                startX = e.clientX;
                startY = e.clientY;
                startPanX = panX;
                startPanY = panY;

                const onPanMove = (e) => {
                    if (!isDragging) return;
                    e.preventDefault();
                    const dx = e.clientX - startX;
                    const dy = e.clientY - startY;
                    panX = startPanX + dx;
                    panY = startPanY + dy;
                    updateTransform();
                };

                const onPanUp = () => {
                    isDragging = false;
                    canvas.style.cursor = 'grab';
                    document.removeEventListener('mousemove', onPanMove);
                    document.removeEventListener('mouseup', onPanUp);
                };

                document.addEventListener('mousemove', onPanMove);
                document.addEventListener('mouseup', onPanUp);
            });

            // Mouse Move for Draw
            document.addEventListener('mousemove', (e) => {
                if (isDrawing && isDrawMode && drawBoxEl) {
                    const rect = canvas.getBoundingClientRect();
                    const mouseX = e.clientX - rect.left;
                    const mouseY = e.clientY - rect.top;
                    const wx = (mouseX - panX) / scale;
                    const wy = (mouseY - panY) / scale;

                    const left = Math.min(drawStartX, wx);
                    const top = Math.min(drawStartY, wy);
                    const width = Math.abs(wx - drawStartX);
                    const height = Math.abs(wy - drawStartY);

                    drawBoxEl.style.left = left + 'px';
                    drawBoxEl.style.top = top + 'px';
                    drawBoxEl.style.width = width + 'px';
                    drawBoxEl.style.height = height + 'px';
                }
            });

            document.addEventListener('mouseup', (e) => {
                if (isDrawing && isDrawMode && drawBoxEl) {
                    isDrawing = false;
                    // Finalize
                    const width = parseFloat(drawBoxEl.style.width);
                    const height = parseFloat(drawBoxEl.style.height);
                    const x = parseFloat(drawBoxEl.style.left);
                    const y = parseFloat(drawBoxEl.style.top);

                    drawBoxEl.remove();
                    drawBoxEl = null;

                    if (width > 50 && height > 50) {
                        // Ask for Page Name
                        const name = prompt("{{ text('prompt_create_new_page') }}");
                        if (name) {
                            // Create Page at X, Y
                            fetch('{{ route('builder.pages.store', $website->id) }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                },
                                body: JSON.stringify({
                                    name: name,
                                    template: 'basic', // Default to empty/basic or ask?
                                    x: Math.round(x),
                                    y: Math.round(y)
                                })
                            }).then(r => r.json()).then(data => {
                                if (data.success) {
                                    window.location.reload();
                                }
                            });
                        }
                    }
                }
            });

            // --- Wheel Zoom ---
            canvas.addEventListener('wheel', (e) => {
                if (e.ctrlKey || e.metaKey) {
                    e.preventDefault();
                    const rect = canvas.getBoundingClientRect();
                    const mouseX = e.clientX - rect.left;
                    const mouseY = e.clientY - rect.top;

                    // World point under mouse
                    const wx = (mouseX - panX) / scale;
                    const wy = (mouseY - panY) / scale;

                    const factor = e.deltaY > 0 ? 0.9 : 1.1;
                    let newScale = scale * factor;
                    newScale = Math.max(0.1, Math.min(newScale, 5));

                    // Adjust pan to keep world point under mouse
                    panX = mouseX - wx * newScale;
                    panY = mouseY - wy * newScale;
                    scale = newScale;

                    updateTransform();
                } else {
                    // Start panning if not zooming? Or default scroll?
                    // Let's allow default scroll if not zooming, OR map to Pan
                    // Map to Pan usually better for infinite canvas
                    e.preventDefault();
                    panX -= e.deltaX;
                    panY -= e.deltaY;
                    updateTransform();
                }
            }, { passive: false });

            // --- Draggable Cards ---
            const cards = document.querySelectorAll('.page-card');
            cards.forEach(card => {
                const handle = card.querySelector('.handle');

                handle.addEventListener('mousedown', (e) => {
                    e.stopPropagation();

                    const startX = e.clientX;
                    const startY = e.clientY;
                    const initialLeft = parseInt(card.style.left || 0);
                    const initialTop = parseInt(card.style.top || 0);

                    // Stop transitions during drag for responsiveness
                    card.style.transition = 'none';

                    function onMouseMove(event) {
                        const deltaX = (event.clientX - startX) / scale; // Adjust for Zoom
                        const deltaY = (event.clientY - startY) / scale;

                        card.style.left = (initialLeft + deltaX) + 'px';
                        card.style.top = (initialTop + deltaY) + 'px';

                        redrawConnections();
                    }

                    document.addEventListener('mousemove', onMouseMove);

                    handle.onmouseup = function () {
                        document.removeEventListener('mousemove', onMouseMove);
                        handle.onmouseup = null;

                        // Restore transition
                        card.style.transition = 'box-shadow 0.2s';

                        // Save new position
                        const newX = parseInt(card.style.left);
                        const newY = parseInt(card.style.top);
                        const pageId = card.dataset.pageId;

                        fetch(`/builder/{{ $website->id }}/flow/page/${pageId}/position`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({ x: newX, y: newY })
                        });
                    };
                });

                handle.ondragstart = function () { return false; };
            });

            // --- Initialize Sortable for dropping BLOCKS into Cards ---
            // Re-use logic from edit.blade.php but adapted for multiple dropzones
            // Initialize sidebar Draggables
            initSidebarDraggable('draggable-components');

            // Init dropzones inside cards
            var pageDropzones = document.querySelectorAll('.builder-dropzone');
            pageDropzones.forEach(function (el) {
                new Sortable(el, {
                    group: 'blocks', // Accept from sidebar
                    animation: 150,
                    ghostClass: 'bg-light',
                    fallbackOnBody: true, // Crucial for moving between zoom/transform contexts? Sortable mighty struggle with Scale
                    swapThreshold: 0.65,

                    onAdd: function (evt) {
                        var item = evt.item;
                        if (item.classList.contains('component-item')) {
                            var type = item.getAttribute('data-type');
                            var pageId = evt.to.dataset.pageId;

                            // We need to properly remove the clone provided by Sortable
                            item.remove();

                            console.log('Adding Block to Page:', { type, pageId });

                            // Call Add Block Endpoint
                            // We need to render the new block and append it. 
                            // Or just reload content for that page.

                            // Reuse htmx.ajax? Or Fetch?
                            // HTMX might conflict if we target the dropzone since Sortable modified DOM.
                            // Let's use Fetch + Reload Page Content Partial? 
                            // Actually, let's trigger a flow-view specific block add.

                            // For MVP, trigger full reload or specific partial load.
                            // Use Fetch for robust handling
                            const formData = new FormData();
                            formData.append('type', type);
                            formData.append('page_id', pageId);
                            // formData.append('index', newIndex); // pending sort logic

                            fetch('{{ route('builder.block.add', $website->id) }}', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'text/html'
                                },
                                body: formData
                            })
                                .then(response => {
                                    if (response.redirected) {
                                        console.error('Redirected to:', response.url);
                                        window.location.reload(); // Fallback
                                        return;
                                    }
                                    return response.text();
                                })
                                .then(html => {
                                    // Parse HTML to extract just the blocks if needed, or replace content
                                    // The response is the full canvas view (with container).
                                    // We want to replace the INNER html of our dropzone, but the response has a container wrapper.
                                    // Let's create a temp div
                                    const temp = document.createElement('div');
                                    temp.innerHTML = html;

                                    const newContent = temp.querySelector('.builder-canvas-content');
                                    const targetContainer = document.getElementById('canvas-container-' + pageId);

                                    if (newContent && targetContainer) {
                                        targetContainer.innerHTML = newContent.innerHTML;
                                        // Re-init things if needed (e.g. scripts)
                                    } else if (targetContainer) {
                                        // Fallback if structure is different
                                        targetContainer.innerHTML = html;
                                    }

                                    // Redraw connections as size might change
                                    if (typeof redrawConnections === 'function') redrawConnections();
                                })
                                .catch(err => console.error('Block Add Error:', err));
                        }
                    }
                });
            });

            // --- Robust Block Deletion (Fixing 302 Redir) ---
            window.deleteFlowBlock = function(e, blockId, pageId) {
                e.stopPropagation();
                if(!confirm('{{ text('confirm_delete_block') }}')) return;

                const url = `/builder/{{ $website->id }}/block/${blockId}?page_id=${pageId}`;
                
                fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'text/html'
                    }
                })
                .then(response => {
                    if (response.redirected) {
                         console.error('Redirected delete:', response.url);
                         // Fallback reload
                         window.location.reload(); 
                         return;
                    }
                    if (!response.ok) throw new Error('Delete failed');
                    return response.text();
                })
                .then(html => {
                     // The response is the full canvas content for the page.
                     // We need to swap it into the container.
                    const temp = document.createElement('div');
                    temp.innerHTML = html;
                    
                    const newContent = temp.querySelector('.builder-canvas-content');
                    const targetContainer = document.getElementById('canvas-container-' + pageId);
                    
                    if (newContent && targetContainer) {
                        targetContainer.innerHTML = newContent.innerHTML;
                        // Re-init Sortable? Probably needed if we just nuked the DOM.
                        // Actually Sortable instance is attached to the element. 
                        // If we replace innerHTML, we might lose listeners?
                        // Sortable attaches to the CONTAINER. We are replacing INNER HTML. 
                        // It should be fine? 
                        // Wait, Sortable maintains references to children? 
                        // Usually replacing innerHTML is risky for bound events.
                        // But let's try. If drag breaks, we re-init.
                    } else if (targetContainer) {
                         targetContainer.innerHTML = html;
                    }
                    if(typeof redrawConnections === 'function') redrawConnections();
                })
                .catch(err => console.error('Delete Error:', err));
            };


            // --- Connections ---
            // ... (keep existing connection logic if invalid line numbers, just appending this listener)

            // --- HTMX Listener for Block Settings ---
            document.body.addEventListener('htmx:configRequest', function (evt) {
                // Check if this request is for block settings
                if (evt.detail.elt.getAttribute('hx-target') === '#builder-settings-panel' ||
                    evt.detail.elt.getAttribute('hx-get')?.includes('/settings')) {

                    showRightSidebar();
                    // Switch Panels
                    const pagePanel = document.getElementById('page-settings-panel');
                    const blockPanel = document.getElementById('builder-settings-panel');
                    const emptyPanel = document.getElementById('sidebar-empty-state');

                    if (pagePanel) pagePanel.style.display = 'none';
                    if (emptyPanel) emptyPanel.style.display = 'none';
                    if (blockPanel) blockPanel.style.display = 'block';

                    // Also select the block visually if possible
                    const block = evt.detail.elt.closest('.builder-block');
                    if (block) {
                        document.querySelectorAll('.selected-block').forEach(el => el.classList.remove('selected-block'));
                        block.classList.add('selected-block');
                    }
                }
            });

            // Create SVG container for lines inside the pages container so they scroll with it
            const svgNS = "http://www.w3.org/2000/svg";
            const linesSvg = document.createElementNS(svgNS, "svg");
            linesSvg.id = 'lines-svg-container';
            linesSvg.style.position = 'absolute';
            
            // Large Canvas Strategy (Robust)
            const canvasSize = 40000;
            const canvasOffset = 20000;
            
            linesSvg.style.top = '-' + canvasOffset + 'px';
            linesSvg.style.left = '-' + canvasOffset + 'px';
            linesSvg.style.width = canvasSize + 'px';
            linesSvg.style.height = canvasSize + 'px';
            linesSvg.style.pointerEvents = 'none';
            linesSvg.style.zIndex = 0;

            // Unique Marker ID
            const markerId = 'arrowhead-{{ $website->id }}';

            // Arrowhead
            const defs = document.createElementNS(svgNS, 'defs');
            const marker = document.createElementNS(svgNS, 'marker');
            marker.setAttribute('id', markerId);
            marker.setAttribute('markerWidth', '10');
            marker.setAttribute('markerHeight', '7');
            marker.setAttribute('refX', '10'); // Tip of arrow
            marker.setAttribute('refY', '3.5');
            marker.setAttribute('orient', 'auto');
            const polygon = document.createElementNS(svgNS, 'polygon');
            polygon.setAttribute('points', '0 0, 10 3.5, 0 7');
            polygon.setAttribute('fill', '#007bff');
            marker.appendChild(polygon);
            defs.appendChild(marker);
            linesSvg.appendChild(defs);

            container.insertBefore(linesSvg, container.firstChild);

            // Cleanup
            if (document.getElementById('connections-layer')) document.getElementById('connections-layer').remove();

            function redrawConnections() {
                const svgContainer = document.getElementById('lines-svg-container');
                // clear lines only
                const lines = svgContainer.querySelectorAll('line');
                lines.forEach(l => l.remove());

                cards.forEach(card => {
                    const links = card.querySelectorAll('.page-links span');
                    links.forEach(link => {
                        const targetId = link.dataset.targetId;
                        const targetCard = document.getElementById('page-' + targetId);
                        if (targetCard) drawLine(card, targetCard, svgContainer);
                    });
                });
            }

            function drawLine(source, target, svgContainer) {
                // Coordinates relative to #pages-container (0,0)
                // SVG is at (-20000, -20000)
                const offX = canvasOffset;
                const offY = canvasOffset;

                const start = {
                    x: parseInt(source.style.left) + source.offsetWidth / 2,
                    y: parseInt(source.style.top) + source.offsetHeight / 2
                };
                const end = {
                    x: parseInt(target.style.left) + target.offsetWidth / 2,
                    y: parseInt(target.style.top) + target.offsetHeight / 2
                };

                // Calculate intersection with Target Card border
                // Simple box intersection
                const angle = Math.atan2(end.y - start.y, end.x - start.x);
                const w = target.offsetWidth / 2;
                const h = target.offsetHeight / 2;
                
                // Calculate distance to edge based on angle
                // Box intersection logic:
                // x = w, y = w * tan(angle)
                // if abs(y) > h, then y = h, x = h / tan(angle)
                // Signs handled by cos/sin
                
                let distToEdgeX = Math.abs(w / Math.cos(angle));
                let distToEdgeY = Math.abs(h / Math.sin(angle));
                let dist = Math.min(distToEdgeX, distToEdgeY);
                
                // Offset endpoint by distance to edge (minus a bit of padding for marker)
                const padding = 5; 
                const targetEdgeX = end.x - (Math.cos(angle) * (dist + padding));
                const targetEdgeY = end.y - (Math.sin(angle) * (dist + padding));

                const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
                line.setAttribute('x1', start.x + offX);
                line.setAttribute('y1', start.y + offY);
                line.setAttribute('x2', targetEdgeX + offX);
                line.setAttribute('y2', targetEdgeY + offY);
                line.setAttribute('stroke', '#007bff');
                line.setAttribute('stroke-width', '2');
                line.setAttribute('stroke-opacity', '0.6');
                line.setAttribute('marker-end', 'url(#' + markerId + ')');
                svgContainer.appendChild(line);
            }

            redrawConnections();


            // --- Block Selection & Sidebar Toggle (Flow View) ---
            document.addEventListener('click', function (e) {
                // Check if clicked inside sidebar - ignore
                if (e.target.closest('.builder-sidebar-right')) return;

                const block = e.target.closest('.builder-block');
                const sidebar = document.querySelector('.builder-sidebar-right');

                // Remove previous selection highlight from blocks
                document.querySelectorAll('.selected-block').forEach(el => el.classList.remove('selected-block'));

                if (block) {
                    block.classList.add('selected-block');
                    if (sidebar) {
                        sidebar.style.display = 'block';
                        // Switch panels
                        const pagePanel = document.getElementById('page-settings-panel');
                        const blockPanel = document.getElementById('builder-settings-panel');
                        const emptyPanel = document.getElementById('sidebar-empty-state');

                        if (pagePanel) pagePanel.style.display = 'none';
                        if (emptyPanel) emptyPanel.style.display = 'none';
                        if (blockPanel) blockPanel.style.display = 'block';
                    }
                } else {
                    // If clicked on canvas background (not a page card, not a block), hide sidebar
                    // But wait, if we clicked the "Settings" button on a page card, we shouldn't hide it immediately?
                    // The "Settings" button onclick runs AFTER this listener if we are not careful, or BEFORE?
                    // The button click handler `openPageSettings` handles opening. 
                    // We just need to make sure this Global Click Listener doesn't immediately close it if the click originated on the Settings button.
                    if (e.target.closest('.page-controls') || e.target.closest('#pageSettingsModal')) {
                        return; // Don't hide if clicking controls
                    }

                    if (e.target.closest('.builder-block') === null) {
                        // We are clicking background. 
                        // Hide everything.
                        if (sidebar) sidebar.style.display = 'none';
                    }
                }
            });

            // Initial State Load
            loadState();
        });

        function initSidebarDraggable(id) {
            var sidebar = document.getElementById(id);
            if (sidebar) {
                new Sortable(sidebar, {
                    group: {
                        name: 'blocks',
                        pull: 'clone',
                        put: false
                    },
                    sort: false
                });
            }
        }

        function initSidebarDraggable(id) {
            var sidebar = document.getElementById(id);
            if (sidebar) {
                new Sortable(sidebar, {
                    group: {
                        name: 'blocks',
                        pull: 'clone',
                        put: false
                    },
                    sort: false
                });
            }
        }

        // Helper to manage Right Sidebar Visibility
        function hideRightSidebar() {
            const sidebar = document.querySelector('.builder-sidebar-right');
            if (sidebar) sidebar.style.display = 'none';
        }

        function showRightSidebar() {
            const sidebar = document.querySelector('.builder-sidebar-right');
            if (sidebar) sidebar.style.display = 'block';
        }

        // Page Control Functions
        function openPageSettings(id, name, slug, seoTitle, seoDescription) {
            document.getElementById('settingsPageId').value = id;
            document.getElementById('settingsPageName').value = name;
            document.getElementById('settingsPageSlug').value = slug;
            document.getElementById('settingsSeoTitle').value = seoTitle;
            document.getElementById('settingsSeoDescription').value = seoDescription;

            // Show Sidebar
            showRightSidebar();

            // Toggle Panels
            document.getElementById('page-settings-panel').style.display = 'block';
            document.getElementById('builder-settings-panel').style.display = 'none';
            if (document.getElementById('sidebar-empty-state')) document.getElementById('sidebar-empty-state').style.display = 'none';
        }

        function savePageSettings() {
            const form = document.getElementById('pageSettingsForm');
            const id = document.getElementById('settingsPageId').value;
            const data = new FormData(form);
            const object = {};
            data.forEach((value, key) => object[key] = value);

            fetch(`/builder/{{ $website->id }}/pages/${id}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify(object)
            }).then(r => r.json()).then(data => {
                if (data.success) {
                    hideRightSidebar();
                    window.location.reload(); // Refresh to show updates
                }
            });
        }

        function deletePage(id) {
            if (confirm('Are you sure you want to delete this page? This cannot be undone.')) {
                fetch(`/builder/{{ $website->id }}/pages/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                }).then(r => r.json()).then(data => {
                    if (data.success) {
                        const card = document.getElementById('page-' + id);
                        if (card) card.remove();
                        // Also remove lines
                        const svgContainer = document.getElementById('lines-svg-container');
                        if (svgContainer) {
                            const lines = svgContainer.querySelectorAll('line');
                            lines.forEach(l => l.remove());
                            window.location.reload();
                        }
                    }
                });
            }
        }
    </script>
@endsection

@section('left-sidebar')
    @include('builder.partials.sidebar-left', ['mode' => 'flow', 'website' => $website])
@endsection

@section('right-sidebar')
    <div id="right-sidebar-content" class="h-100 overflow-auto">
        {{-- Page Settings Panel --}}
        <div id="page-settings-panel" style="display: none;">
            <div class="ml-1 px-3 py-3 border-bottom bg-white d-flex justify-content-between align-items-center sticky-top">
                <h6 class="mb-0 font-weight-bold">Page Settings</h6>
                <button class="btn btn-sm btn-light" onclick="hideRightSidebar()"><i class="bi bi-x"></i></button>
            </div>
            <div class="p-3">
                <form id="pageSettingsForm">
                    <input type="hidden" name="page_id" id="settingsPageId">
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted">Page Name</label>
                        <input type="text" class="form-control form-control-sm" name="name" id="settingsPageName" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted">Slug (URL)</label>
                        <div class="input-group input-group-sm">
                            <div class="input-group-prepend">
                                <span class="input-group-text">/</span>
                            </div>
                            <input type="text" class="form-control" name="slug" id="settingsPageSlug"
                                placeholder="Auto-generated">
                        </div>
                    </div>

                    <hr class="my-3">
                    <h6 class="small font-weight-bold text-uppercase text-muted mb-3">SEO Configuration</h6>

                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted">Meta Title</label>
                        <input type="text" class="form-control form-control-sm" name="seo_title" id="settingsSeoTitle">
                    </div>
                    <div class="form-group mb-3">
                        <label class="small font-weight-bold text-muted">Meta Description</label>
                        <textarea class="form-control form-control-sm" name="seo_description" id="settingsSeoDescription"
                            rows="4"></textarea>
                    </div>

                    <div class="pt-2">
                        <button type="button" class="btn btn-primary btn-block btn-sm" onclick="savePageSettings()">Save
                            Changes</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Block Settings Panel --}}
        <div id="builder-settings-panel"></div>

        {{-- Empty State (Optional, mostly hidden by logic) --}}
        <div id="sidebar-empty-state" class="text-center p-5 text-muted" style="display:none;">
            <i class="bi bi-arrow-left-circle display-4"></i>
            <p class="mt-3 small">Select a page or block to edit</p>
        </div>
    </div>
@endsection