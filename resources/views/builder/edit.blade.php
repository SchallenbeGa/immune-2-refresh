@extends('layouts.editor')

@section('canvas-url', route('builder.canvas', $website->id))

@section('canvas')
    {{-- Initial Loading State --}}
    <div class="text-center p-5 text-muted">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="mt-2">{{ text('msg_loading_editor') }}</p>
    </div>

    {{-- Trigger load on the parent #builder-canvas --}}
    <div hx-get="{{ route('builder.canvas', $website->id) }}" hx-trigger="load" hx-target="#builder-canvas"
        hx-swap="innerHTML" class="d-none"></div>
@endsection
@section('topbar')
    <div class="d-flex align-items-center">
        <button class="btn btn-sm btn-light border mr-3" onclick="toggleLeftSidebar()" title="Toggle Sidebar">
            <i class="bi bi-layout-sidebar"></i>
        </button>
        @include('builder.partials.navbar', ['active' => 'editor', 'website' => $website])
    </div>

    <div class="d-flex align-items-center ml-auto">
        {{-- Editor Specific Tools --}}

        {{-- Responsive Toggles --}}
        <div class="btn-group btn-group-sm mr-3" style="display: flex;">
            <button type="button" class="btn btn-light active" onclick="setResponsive(this, 'desktop')"
                title="{{ text('device_desktop') }}"><i class="bi bi-laptop"></i></button>
            <button type="button" class="btn btn-light" onclick="setResponsive(this, 'tablet')"
                title="{{ text('device_tablet') }}"><i class="bi bi-tablet"></i></button>
            <button type="button" class="btn btn-light" onclick="setResponsive(this, 'mobile')"
                title="{{ text('device_mobile') }}"><i class="bi bi-phone"></i></button>
        </div>

        {{-- Undo/Redo --}}
        <div class="btn-group btn-group-sm mr-3" style="display: flex;">
            <button class="btn btn-sm btn-outline-secondary" hx-post="{{ route('builder.undo', $website->id) }}"
                hx-target="#builder-canvas" title="{{ text('btn_undo') }}"><i
                    class="bi bi-arrow-counterclockwise"></i></button>
            <button class="btn btn-sm btn-outline-secondary" hx-post="{{ route('builder.redo', $website->id) }}"
                hx-target="#builder-canvas" title="{{ text('btn_redo') }}"><i class="bi bi-arrow-clockwise"></i></button>
        </div>

        {{-- Export --}}
        <form action="{{ route('builder.export.code', $website->id) }}" method="POST" class="d-inline-block mr-2">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-dark" title="{{ text('btn_export_laravel') }}">
                <i class="bi bi-code-slash"></i>
            </button>
        </form>

        {{-- Save --}}
        <button class="btn btn-sm btn-primary mr-2" hx-post="{{ route('builder.save', $website->id) }}" hx-trigger="click"
            hx-vals='{"_token": "{{ csrf_token() }}"}' hx-target="#save-indicator" hx-swap="outerHTML">
            {{ text('btn_save') }} <span id="save-indicator" class="htmx-indicator spinner-border spinner-border-sm ml-1"
                role="status"></span>
        </button>

        <button class="btn btn-sm btn-light border" onclick="toggleSidebar()" title="Toggle Properties">
            <i class="bi bi-layout-sidebar-reverse"></i>
        </button>
    </div>
@endsection

@section('left-sidebar')
    @include('builder.partials.sidebar-left', ['mode' => 'editor', 'website' => $website])
@endsection



@section('canvas')
    <!-- Content loaded via HTMX -->
@endsection

@section('right-sidebar')
    <div id="builder-settings-panel" class="h-100">
        <div class="mt-1 p-5 text-center text-muted mt-5">
            <i class="bi bi-gear display-4 mb-3 d-block opacity-50"></i>
            <p>{{ text('msg_select_element') }}</p>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        // Global Loading State
        document.body.addEventListener('htmx:beforeRequest', function (evt) {
            if (evt.detail.target.id === 'builder-canvas') {
                const loader = document.getElementById('canvas-loader');
                if (loader) {
                    loader.classList.add('show');
                }
            }
        });
        document.body.addEventListener('htmx:afterOnLoad', function (evt) {
            if (evt.detail.target.id === 'builder-canvas') {
                const loader = document.getElementById('canvas-loader');
                if (loader) {
                    loader.classList.remove('show');
                }
                initSortable(); // Re-init after HTMX swap
            }
        });

        // Initialize Sortable
        // Initialize Sortable
        function initSortable() {
            // Target the main canvas AND any nested containers designated as dropzones
            var dropzones = document.querySelectorAll('#canvas-container, .builder-dropzone');

            dropzones.forEach(function (el) {
                new Sortable(el, {
                    group: 'blocks', // Share group with sidebar
                    animation: 150,
                    ghostClass: 'bg-light',
                    fallbackOnBody: true,
                    swapThreshold: 0.65,
                    filter: '[contenteditable]', // Ignore contenteditable
                    preventOnFilter: false, // Allow default events (focus/click) on filtered items

                    // Handle REORDERING within/between canvas lists
                    onEnd: function (evt) {
                        // Ignore if this was a "clone" add event (handled by onAdd)
                        // evt.item might be the active element.
                        // If we are dragging from sidebar, onAdd fires on target, onEnd fires on source. 
                        // If we drag existing block, onEnd fires on source.

                        // We only care about reordering existing blocks here.
                        // Existing blocks have a specific class or data attribute we can check?
                        // Sidebar items have `.component-item`. Existing blocks have `.builder-block`.

                        if (!evt.item.classList.contains('builder-block') || evt.item.classList.contains('component-item')) {
                            return; // Let onAdd handle new components
                        }

                        // Check if moved
                        if (evt.to === evt.from && evt.oldIndex === evt.newIndex) return;

                        var blockId = evt.item.dataset.blockId;
                        var parentId = evt.to.dataset.blockId || null;
                        var newIndex = evt.newIndex;
                        var pageId = getPageId();

                        console.log('Moving Block:', { blockId, parentId, newIndex, pageId });

                        htmx.ajax('POST', '{{ route('builder.block.move', $website->id) }}', {
                            target: '#builder-canvas',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            values: {
                                block_id: blockId,
                                parent_id: parentId,
                                new_index: newIndex,
                                page_id: pageId
                            }
                        });
                    },

                    // Handle ADDING new items from sidebar
                    onAdd: function (evt) {
                        // This fires when an item is dropped into this list from another list (sidebar)
                        var item = evt.item;

                        // Check if it's a new component from sidebar
                        if (item.classList.contains('component-item')) {
                            var type = item.getAttribute('data-type');
                            var parentId = evt.to.dataset.blockId || null;
                            var newIndex = evt.newIndex; // We can use this to insert at specific position!
                            var pageId = getPageId();

                            // Remove the dragged clone immediately as we will reload canvas
                            item.remove();

                            console.log('Adding Block via Drop:', { type, pageId, parentId, newIndex });

                            htmx.ajax('POST', '{{ route('builder.block.add', $website->id) }}', {
                                target: '#builder-canvas',
                                headers: {
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                                },
                                values: {
                                    type: type,
                                    page_id: pageId,
                                    parent_id: parentId,
                                    index: newIndex // Use index to place correctly (needs backend support)
                                }
                            });
                        }
                    }
                });
            });

            // Initialize sidebar Draggables (Core)
            initSidebarDraggable('draggable-components');
            initSidebarDraggable('draggable-components-interactive');
            initSidebarDraggable('draggable-components-media');
            initSidebarDraggable('draggable-components-advanced');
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
                    sort: false,
                    // No onEnd needed, handled by target's onAdd
                });
            }
        }

        function getPageId() {
            var val = document.getElementById('active-page-id').value;
            if (val) return val;

            // Fallbacks
            val = new URLSearchParams(window.location.search).get('page_id');
            if (val) return val;

            var canvas = document.getElementById('canvas-container');
            if (canvas) return canvas.getAttribute('data-page-id');

            return null;
        }

        // Global Block Selection Handler
        document.addEventListener('click', function (e) {
            // Check if clicked inside sidebar - reset nothing
            if (e.target.closest('.builder-sidebar-right')) return;

            // Check if clicked element is a builder block or inside one
            var block = e.target.closest('.builder-block');
            var sidebar = document.querySelector('.builder-sidebar-right');

            // Remove previous selection
            document.querySelectorAll('.selected-block').forEach(el => el.classList.remove('selected-block'));

            if (block) {
                // Add selection to clicked block
                block.classList.add('selected-block');

                // Show sidebar
                if (sidebar) {
                    sidebar.classList.remove('collapsed');
                    // Ensure we clear any inline style from previous versions or specific overrides
                    sidebar.style.display = ''; 
                }

                // Fetch settings via HTMX
                var blockId = block.getAttribute('data-block-id') || block.id.replace('block-', '');
                var url = '{{ route('builder.block.settings', [$website->id, ':blockId']) }}'.replace(':blockId', blockId);

                htmx.ajax('GET', url, {
                    target: '#builder-settings-panel',
                    swap: 'innerHTML'
                });

                // Add to dataset for potential future use
                // block.scrollIntoView({ behavior: 'smooth', block: 'center' }); // Optional: auto-scroll
            } else {
                // Determine if we should hide the sidebar
                // If we clicked on the main canvas background or scroll area, but NOT a block
                // And NOT the topbar or left sidebar
                if (e.target.closest('#builder-canvas') || e.target.closest('.builder-canvas-scroller')) {
                    if (sidebar) sidebar.classList.add('collapsed');
                }
            }
        });

        // Initialize Sidebar State
        document.addEventListener('DOMContentLoaded', function() {
             const rightSidebar = document.getElementById('right_sidebar');
             if(rightSidebar) {
                 rightSidebar.classList.add('collapsed');
             }
        });

        // Prevent link navigation in builder
        document.addEventListener('click', function (e) {
            if (e.target.closest('.builder-block')) {
                // Allow specific editor buttons (delete, etc)
                if (e.target.closest('.block-overlay')) return;

                // Prevent default for all other clicks (links, submits)
                e.preventDefault();

                // If it's not the block container itself (bubbling), trigger the settings manually if needed
                // But HTMX handles the block click. We just need to stop the link.
            }
        });

        // Responsive Mode
        window.setResponsive = function (btn, mode) {
            const canvas = document.getElementById('builder-canvas');

            // Reset styles
            canvas.style.transition = 'all 0.3s ease';
            canvas.style.maxWidth = '100%';
            canvas.style.margin = '0';
            canvas.style.borderLeft = 'none';
            canvas.style.borderRight = 'none';

            // Active state
            const group = btn.closest('.btn-group');
            group.querySelectorAll('.btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            if (mode === 'mobile') {
                canvas.style.maxWidth = '375px';
                canvas.style.margin = '0 auto';
                canvas.style.borderLeft = '1px solid #ddd';
                canvas.style.borderRight = '1px solid #ddd';
            } else if (mode === 'tablet') {
                canvas.style.maxWidth = '768px';
                canvas.style.margin = '0 auto';
                canvas.style.borderLeft = '1px solid #ddd';
                canvas.style.borderRight = '1px solid #ddd';
            }
        };

        // Autosave / Save Feedback
        // Since backend is real-time, we just use this to reassure the user periodically
        setInterval(function () {
            htmx.ajax('POST', '{{ route('builder.save', $website->id) }}', {
                target: '#save-indicator',
                swap: 'outerHTML',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });
        }, 30000);

        // Inline Editing Handler
        document.addEventListener('blur', function (e) {
            if (e.target.isContentEditable) {
                var el = e.target;
                var block = el.closest('[data-block-id]') || el.closest('.builder-block');

                if (!block) {
                    console.warn('No block found for contenteditable element', el);
                    return;
                }

                var blockId = block.getAttribute('data-block-id') || block.id.replace('block-', '');
                var key = el.getAttribute('data-setting-key');
                var value = el.innerHTML;
                var pageId = document.getElementById('active-page-id').value;

                if (blockId && key) {
                    console.log('Updating Block Text:', { blockId, key, value, pageId });

                    // Construct the route dynamically
                    var url = '{{ route('builder.block.update', [$website->id, ':blockId']) }}';
                    url = url.replace(':blockId', blockId);

                    console.log('Making request to:', url);

                    // Send as form-encoded data
                    var params = new URLSearchParams();
                    params.append('_token', document.querySelector('meta[name="csrf-token"]').content);
                    params.append('settings[' + key + ']', value);
                    params.append('page_id', pageId);

                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            'X-Requested-With': 'XMLHttpRequest',
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: params.toString()
                    }).then(response => response.text()).then(html => {
                        console.log('Save successful!', html);
                        // Process HTMX OOB swaps manually
                        htmx.process(document.body);
                    }).catch(error => {
                        console.error('Save failed:', error);
                    });

                    // Optional: Trigger autosave indicator
                    htmx.trigger('#save-indicator', 'click');
                }
            }
        }, true); // Capture phase to ensure we catch blur events

        // Init on load
        document.addEventListener('DOMContentLoaded', initSortable);
    </script>
@endpush