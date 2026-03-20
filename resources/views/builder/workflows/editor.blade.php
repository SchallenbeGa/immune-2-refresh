@extends('layouts.editor')

@section('topbar')
    <style>
        :root {
            --node-width: 240px;
            --node-bg: #fff;
            --node-border: #dee2e6;
            --node-header-bg: #f8f9fa;
            --primary-color: #0d6efd;
            --connection-color: #adb5bd;
        }

        /* Node Styling */
        .workflow-node {
            width: var(--node-width);
            background: var(--node-bg);
            border: 1px solid var(--node-border);
            border-radius: 8px;
            position: absolute;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            z-index: 10;
            user-select: none;
            transition: box-shadow 0.2s, border-color 0.2s, transform 0.2s ease;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .workflow-node:hover {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transform: translateY(-2px);
            z-index: 15;
        }

        .workflow-node-header {
            background: var(--node-header-bg);
            padding: 10px 15px;
            border-bottom: 1px solid var(--node-border);
            font-weight: 600;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            cursor: grab;
            color: #1a202c;
        }

        .workflow-node-body {
            padding: 15px;
            font-size: 0.85rem;
            color: #4a5568;
            background: #fff;
        }

        /* Running States */
        .node-running {
            border-color: #fd7e14 !important;
            box-shadow: 0 0 0 2px rgba(253, 126, 20, 0.3) !important;
        }

        .node-running .workflow-node-header {
            background: linear-gradient(to right, #fff3cd, #ffeeba);
        }

        .node-success {
            border-color: #28a745 !important;
            box-shadow: 0 0 0 2px rgba(40, 167, 69, 0.3) !important;
        }

        .node-success .workflow-node-header {
            background: linear-gradient(to right, #d4edda, #c3e6cb);
        }

        .node-error {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 2px rgba(220, 53, 69, 0.3) !important;
        }

        .node-error .workflow-node-header {
            background: linear-gradient(to right, #f8d7da, #f5c6cb);
        }

        /* Logs Panel */
        #logs-panel {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 250px;
            background: #1a202c;
            color: #f8f9fa;
            z-index: 1000;
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            transform: translateY(100%);
            border-top: 1px solid #4a5568;
            display: flex;
            flex-direction: column;
        }

        #logs-panel.open {
            transform: translateY(0);
        }

        .log-entry {
            padding: 6px 12px;
            border-bottom: 1px solid #2d3748;
            font-family: 'Menlo', 'Monaco', 'Courier New', monospace;
            font-size: 11px;
            display: flex;
            gap: 10px;
        }

        .log-entry.log-running {
            color: #f6ad55;
        }

        .log-entry.log-success {
            color: #68d391;
        }

        .log-entry.log-error {
            color: #fc8181;
        }

        #logs-toggle {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1001;
        }

        /* Ports */
        .node-port {
            width: 12px;
            height: 12px;
            background: #fff;
            border: 2px solid var(--connection-color);
            border-radius: 50%;
            position: absolute;
            z-index: 20;
            cursor: crosshair;
            transition: all 0.2s;
        }

        .node-port:hover {
            background: var(--connection-color);
            transform: scale(1.2);
        }

        .node-port.input-port {
            top: -6px;
            left: 50%;
            transform: translateX(-50%);
        }

        .node-port.output-port {
            bottom: -6px;
            left: 50%;
            transform: translateX(-50%);
        }

        .node-port.output-true {
            bottom: -6px;
            left: 30%;
            transform: translateX(-50%);
            background: #d4edda;
            border-color: #28a745;
        }

        .node-port.output-false {
            bottom: -6px;
            left: 70%;
            transform: translateX(-50%);
            background: #f8d7da;
            border-color: #dc3545;
        }

        /* Tab Content Visibility */
        .tab-content>.tab-pane {
            display: none;
        }

        .tab-content>.active {
            display: block;
        }
    </style>
    <div class="d-flex align-items-center justify-content-between w-100 px-3">
        <div class="d-flex align-items-center" style="gap: 0.5rem;">
            <button class="btn btn-sm btn-light mr-2 border" onclick="toggleLeftSidebar()" title="Toggle Sidebar">
                <i class="bi bi-layout-sidebar"></i>
            </button>
            <a href="{{ route('builder.workflows.index', $website->id) }}" class="btn btn-sm btn-outline-secondary mr-3">
                <i class="bi bi-arrow-left"></i> Back
            </a>
            <h5 class="font-weight-bold ml-2">{{ $workflow->name }}</h5>
            <span class="badge badge-light border ml-2">{{ $workflow->trigger_type }}</span>
        </div>
        <div class="d-flex align-items-center">
            @if($queuedTasks->count() > 0)
                <button class="btn btn-warning btn-sm mr-2 shadow-sm" data-toggle="modal" data-target="#queueModal">
                    <i class="bi bi-hourglass-split mr-1"></i> Queue: {{ $queuedTasks->count() }}
                </button>
            @else
                <button class="btn btn-outline-secondary btn-sm mr-2 border-0" disabled>
                    <i class="bi bi-check-circle mr-1"></i> Queue: 0
                </button>
            @endif

            <button class="btn btn-primary btn-sm mr-2" id="save-workflow">
                <i class="bi bi-save mr-1"></i> Save Workflow
            </button>
            <button class="btn btn-sm btn-light border" onclick="toggleSidebar()" title="Toggle Settings">
                <i class="bi bi-layout-sidebar-reverse"></i>
            </button>
        </div>
    </div>
@endsection

@section('modals')
    <!-- Queue Modal -->
    <div class="modal fade" id="queueModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Queued Executions</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-0">
                    <table class="table table-striped mb-0 small">
                        <thead>
                            <tr>
                                <th>Task ID</th>
                                <th>Status</th>
                                <th>Diff</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($queuedTasks as $task)
                                <tr>
                                    <td><code>{{ $task->id }}</code></td>
                                    <td>{{ ucfirst($task->status) }}</td>
                                    <td>{{ $task->created_at->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('left-sidebar')
    <h6 class="text-uppercase text-muted small font-weight-bold mb-3">Logic Nodes</h6>
    <div id="node-palette">
        <label class="small font-weight-bold text-muted mt-2">Triggers</label>
        <div class="node-item bg-white border p-2 mb-2 rounded shadow-sm cursor-pointer" draggable="true"
            data-type="trigger" data-action="cron">
            <i class="bi bi-clock-history mr-2 text-warning"></i> Scheduled Cron
        </div>
        <div class="node-item bg-white border p-2 mb-2 rounded shadow-sm cursor-pointer" draggable="true"
            data-type="trigger" data-action="webhook">
            <i class="bi bi-globe mr-2 text-warning"></i> External Webhook
        </div>

        <label class="small font-weight-bold text-muted mt-2">Actions</label>
        <div class="node-item bg-white border p-2 mb-2 rounded shadow-sm cursor-pointer" draggable="true" data-type="action"
            data-action="send_email">
            <i class="bi bi-envelope mr-2"></i> Send Email
        </div>
        <div class="node-item bg-white border p-2 mb-2 rounded shadow-sm cursor-pointer" draggable="true" data-type="action"
            data-action="create_record">
            <i class="bi bi-server mr-2"></i> Create Record
        </div>
        <div class="node-item bg-white border p-2 mb-2 rounded shadow-sm cursor-pointer" draggable="true"
            data-type="condition" data-action="if_else">
            <i class="bi bi-signpost-split mr-2"></i> Condition (If/Else)
        </div>
        <div class="node-item bg-white border p-2 mb-2 rounded shadow-sm cursor-pointer" draggable="true" data-type="action"
            data-action="redirect">
            <i class="bi bi-arrow-right-circle mr-2"></i> Redirect
        </div>
        <div class="node-item bg-white border p-2 mb-2 rounded shadow-sm cursor-pointer" draggable="true" data-type="action"
            data-action="delay">
            <i class="bi bi-clock mr-2"></i> Delay
        </div>
    </div>
@endsection

@section('canvas')
    <div id="workflow-canvas" class="w-100 h-100 position-relative bg-light" style="overflow: hidden; cursor: grab;">
        <svg id="connections-layer" class="position-absolute w-100 h-100" style="pointer-events: none; z-index: 0;"></svg>

        {{-- Primary Workflow Trigger (Always present for this specific workflow type) --}}
        <div class="workflow-node position-absolute border-primary shadow" style="top: 50px; left: 50px;" data-id="trigger"
            data-type="trigger">
            <div class="workflow-node-header">
                <div class="d-flex align-items-center">
                    <i class="bi bi-lightning-fill text-warning mr-2"></i>
                    <span>Start: {{ $workflow->trigger_type }}</span>
                </div>
            </div>
            <div class="workflow-node-body">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="badge badge-light border text-uppercase"
                        style="font-size:10px; letter-spacing:0.5px;">TRIGGER</span>
                </div>
                <div class="small text-muted text-truncate">Workflow Entry Point</div>
            </div>
            <div class="node-port output-port" data-port="out"></div>
        </div>

        {{-- Existing Nodes will be loaded here --}}
    </div>

    {{-- Run Logs Panel --}}
    <div id="logs-panel">
        <div class="d-flex align-items-center justify-content-between p-2 bg-dark border-bottom border-secondary">
            <span class="font-weight-bold small text-uppercase">Workflow Run Logs</span>
            <button class="btn btn-sm btn-outline-light py-0" onclick="toggleLogs()">
                <i class="bi bi-x"></i>
            </button>
        </div>
        <div id="logs-content" class="flex-grow-1 overflow-auto p-2">
            <div class="text-muted small text-center mt-3">Waiting for execution...</div>
        </div>
    </div>
    <button id="logs-toggle" class="btn btn-dark shadow rounded-pill px-3" onclick="toggleLogs()">
        <i class="bi bi-terminal mr-2"></i> Live Logs
    </button>
@endsection

@section('right-sidebar')
    <div class="d-flex flex-column h-100">
        <!-- Tabs (Pill Style) -->
        <div class="p-2 border-bottom">
            <div class="aw-tabs" id="rightSidebarTabs" role="tablist">
                <a class="aw-tab active" id="settings-tab" data-toggle="tab" href="#settings-panel" role="tab"
                    aria-selected="true">Settings</a>
                <a class="aw-tab" id="monitor-tab" data-toggle="tab" href="#monitor-panel" role="tab"
                    aria-selected="false">Monitor</a>
            </div>
        </div>

        <!-- Tab Content -->
        <div class="tab-content flex-grow-1 overflow-hidden position-relative">
            <!-- Settings Panel -->
            <div class="tab-pane fade show active h-100 overflow-auto p-3" id="settings-panel" role="tabpanel">
                <div class="text-center text-muted mt-5">
                    <p>Select a node to configure settings.</p>
                </div>
            </div>

            <!-- Monitor Panel -->
            <div class="tab-pane fade h-100 overflow-auto bg-light" id="monitor-panel" role="tabpanel">
                <div class="text-center text-muted mt-5">
                    <p>Workflow logs will appear here.</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        window.AUTH_USER_ID = {{ auth()->id() }};
        window.AUTH_TOKEN = "{{ $apiToken }}";

        // Global State
        let nodes = [];
        let isDragging = false;
        let currentDragNode = null;
        let dragOffsetX = 0;
        let dragOffsetY = 0;
        const canvas = document.getElementById('workflow-canvas');

        function addNode(type, action, x, y) {
            const el = document.createElement('div');
            const isTrigger = type === 'trigger';

            el.className = 'workflow-node position-absolute bg-white border shadow-sm rounded p-3';
            if (isTrigger) el.classList.add('border-warning');

            // Default coords if missing
            x = x || 100;
            y = y || 100;

            el.style.left = x + 'px';
            el.style.top = y + 'px';

            let icon = 'bi-gear';
            if (action === 'cron') icon = 'bi-clock-history';
            if (action === 'webhook') icon = 'bi-globe';
            if (type === 'condition') icon = 'bi-signpost-split';

            let portsHtml = '';
            if (isTrigger) {
                portsHtml = '<div class="node-port output-port"></div>';
            } else if (type === 'condition') {
                portsHtml = '<div class="node-port input-port"></div><div class="node-port output-true" title="True"></div><div class="node-port output-false" title="False"></div>';
            } else {
                portsHtml = '<div class="node-port input-port"></div><div class="node-port output-port"></div>';
            }

            el.innerHTML = `
                                            <div class="workflow-node-header">
                                                <div class="d-flex align-items-center">
                                                    <i class="bi ${icon} mr-2 ${isTrigger ? 'text-warning' : ''}"></i>
                                                    <span>${formatName(action)}</span>
                                                </div>
                                            </div>
                                            <div class="workflow-node-body">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="badge badge-light border text-uppercase"
                                                        style="font-size:10px; letter-spacing:0.5px;">${type}</span>
                                                </div>
                                                <div class="small text-muted text-truncate">Click to configure</div>
                                            </div>
                                            ${portsHtml}
                                        `;

            // Make draggable
            el.addEventListener('mousedown', startDrag);

            canvas.appendChild(el);
            nodes.push({ el, type, action, x, y });
        }

        function formatName(str) {
            return str.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
        }

        function startDrag(e) {
            if (e.target.classList.contains('node-port')) return;
            isDragging = true;
            currentDragNode = e.currentTarget;
            const rect = currentDragNode.getBoundingClientRect();
            dragOffsetX = e.clientX - rect.left;
            dragOffsetY = e.clientY - rect.top;
        }

        document.addEventListener('mousemove', (e) => {
            if (isDragging && currentDragNode) {
                const canvasRect = canvas.getBoundingClientRect();
                const x = e.clientX - canvasRect.left - dragOffsetX;
                const y = e.clientY - canvasRect.top - dragOffsetY;
                currentDragNode.style.left = x + 'px';
                currentDragNode.style.top = y + 'px';
            }
        });

        document.addEventListener('mouseup', () => {
            isDragging = false;
            currentDragNode = null;
        });

        // Save
        document.getElementById('save-workflow').addEventListener('click', () => {
            const payload = nodes.map(n => ({
                type: n.type,
                action: n.action,
                position: {
                    x: parseInt(n.el.style.left),
                    y: parseInt(n.el.style.top)
                }
            }));

            fetch('{{ route("builder.workflows.update", [$website->id, $workflow->id]) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ nodes: payload })
            }).then(res => res.json())
                .then(data => alert('Workflow saved!'));
        });

        // --- Polling Logic ---
        setInterval(pollRunStatus, 3000);
        let lastRunId = null;

        function toggleLogs() {
            document.getElementById('logs-panel').classList.toggle('open');
        }

        function pollRunStatus() {
            fetch('/api/workflow/{{ $workflow->id }}/runs/latest')
                .then(res => res.json())
                .then(data => {
                    if (!data.run) return;
                    if (lastRunId !== data.run.id) {
                        lastRunId = data.run.id;
                        document.getElementById('logs-panel').classList.add('open');
                        document.getElementById('logs-content').innerHTML = '';
                    }
                    updateVisualization(data.run);
                });
        }

        function updateVisualization(run) {
            const logsContainer = document.getElementById('logs-content');
            document.querySelectorAll('.workflow-node').forEach(el => {
                el.classList.remove('node-running', 'node-success', 'node-error');
            });
            const logs = run.logs || [];
            logsContainer.innerHTML = '';
            logs.forEach(log => {
                const div = document.createElement('div');
                div.className = `log-entry log-${log.status}`;
                div.innerText = `[${new Date(log.updated_at).toLocaleTimeString()}] Node ${log.node_id}: ${log.status}`;
                if (log.error) div.innerText += ` - ${log.error}`;
                logsContainer.appendChild(div);
            });
        }

        // --- Initialization ---
        // Safely parse schema
        try {
            const savedData = @json(json_decode($workflow->schema ?? '{"nodes":[]}', true));
            if (savedData && savedData.nodes && Array.isArray(savedData.nodes)) {
                savedData.nodes.forEach(n => {
                    // Check if this is the start trigger; we currently have a static one.
                    // If the saved node is "trigger", we might skip it to avoid duplication with static HTML.
                    if (n.type === 'trigger' && document.querySelector(`.workflow-node[data-type="trigger"]`)) {
                        // Update the STATIC node's position instead of adding a new one
                        const staticTrigger = document.querySelector(`.workflow-node[data-type="trigger"]`);
                        staticTrigger.style.left = (n.position?.x || 50) + 'px';
                        staticTrigger.style.top = (n.position?.y || 50) + 'px';

                        // Add to nodes array so it saves correctly next time
                        nodes.push({ el: staticTrigger, type: n.type, action: n.action, x: n.position?.x, y: n.position?.y });

                        // Attach drag listener to static node if not already attached
                        staticTrigger.removeEventListener('mousedown', startDrag);
                        staticTrigger.addEventListener('mousedown', startDrag);
                    } else {
                        const x = n.position?.x || 100 + (nodes.length * 20); // Fallback staggering
                        const y = n.position?.y || 100 + (nodes.length * 20);
                        addNode(n.type, n.action, x, y);
                    }
                });
            }
        } catch (e) {
            console.error("Error initializing workflow:", e);
        }

    </script>
    <script>
        // Tab Handling
        document.addEventListener('click', function (e) {
            if (e.target.matches('.aw-tab') || e.target.closest('.aw-tab')) {
                e.preventDefault();
                const tab = e.target.matches('.aw-tab') ? e.target : e.target.closest('.aw-tab');
                const targetId = tab.getAttribute('href');

                // Update Tabs
                const container = tab.closest('.aw-tabs');
                container.querySelectorAll('.aw-tab').forEach(t => {
                    t.classList.remove('active');
                    t.setAttribute('aria-selected', 'false');
                });
                tab.classList.add('active');
                tab.setAttribute('aria-selected', 'true');

                // Update Content
                const contentContainer = document.querySelector('.tab-content'); // Assuming simple structure
                // Ideally search within the same context or by ID if globally unique
                const targetPanel = document.querySelector(targetId);
                if (targetPanel && targetPanel.parentElement) {
                    targetPanel.parentElement.querySelectorAll('.tab-pane').forEach(p => {
                        p.classList.remove('show', 'active');
                    });
                    targetPanel.classList.add('show', 'active');
                }
            }
        });
    </script>
@endpush