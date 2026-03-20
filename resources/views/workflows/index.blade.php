@extends('layouts.app')

@section('content')
<div class="easy_form_layout bg-white">
   

    <div class="easy-editor-content" id="edit_div" style="overflow-y: auto;">
        <div class="container py-4">
        <div class="row">
            <div class="col-md-12">
                <h2 class="font-weight-bold mb-4">AI Agents & Workflows</h2>
       <button class="btn btn-primary btn-block btn-sm" onclick="openModal('createWorkflowModal')">
                    <i class="bi bi-plus-lg mr-1"></i> New Workflow
                </button>
                <div class="mb-5">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="font-weight-bold mb-0">Locked / Queued Executions</h4>
                        <div class="refresh-spinner" style="display: none;">
                            <span class="spinner-border spinner-border-sm text-primary" role="status"></span>
                            <small class="text-primary ml-1">Updating...</small>
                        </div>
                    </div>
                    <div class="card shadow-sm border-0 overflow-hidden">
                        <div id="executions-table-container">
                            @if($queuedTasks->count() > 0)
                                <table class="table table-hover mb-0">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Workflow</th>
                                            <th>Status</th>
                                            <th>Progress</th>
                                            <th>Queued At</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($queuedTasks as $task)
                                            <tr id="task-row-{{ $task->id }}">
                                                <td>
                                                    <div class="font-weight-bold">
                                                        @if(isset($task->workflow_id))
                                                            <a href="{{ route('workflows.editor', $task->workflow_id) }}" class="text-primary hover-underline">
                                                                {{ $task->workflow_name ?? 'Unknown Workflow' }}
                                                            </a>
                                                        @else
                                                            {{ $task->workflow_name ?? 'Unknown Workflow' }}
                                                        @endif
                                                    </div>
                                                    <small class="text-muted"><code>#{{ $task->id }}</code></small>
                                                </td>
                                                <td>
                                                    @if($task->status == 'processing')
                                                        <span class="badge badge-warning badge-pill px-3">
                                                            <span class="spinner-grow spinner-grow-sm mr-1" role="status" aria-hidden="true"></span>
                                                            Processing
                                                        </span>
                                                    @else
                                                        <span class="badge badge-secondary badge-pill px-3">Pending</span>
                                                    @endif
                                                </td>
                                                <td style="width: 25%;">
                                                    @php
                                                        $result = is_array($task->result) ? $task->result : json_decode($task->result, true);
                                                        $nodeStatuses = $result['node_statuses'] ?? [];
                                                        $completed = 0;
                                                        $totalChunks = $result['total_chunks'] ?? 0;
                                                        $completedChunks = $result['completed_chunks'] ?? 0;
                                                        $total = count($nodeStatuses);

                                                        if ($total > 0) {
                                                            foreach($nodeStatuses as $status) {
                                                                if(isset($status['status']) && in_array($status['status'], ['completed', 'success'])) $completed++;
                                                            }
                                                            $percent = round(($completed / $total) * 100);
                                                        } elseif ($totalChunks > 0) {
                                                            $completed = $completedChunks;
                                                            $total = $totalChunks;
                                                            $percent = $result['progress'] ?? round(($completed / $total) * 100);
                                                        } else {
                                                            $percent = $result['progress'] ?? 0;
                                                        }
                                                        $currentNode = $result['current_node'] ?? null;
                                                        if (!$currentNode && $totalChunks > 0 && $completedChunks < $totalChunks) {
                                                            $currentNode = "Chunk " . ($completedChunks + 1) . "/$totalChunks";
                                                        }
                                                    @endphp
                                                        <div class="progress" style="height: 10px; border-radius: 5px; margin-bottom: 4px; background-color: #e9ecef; border: 1px solid #dee2e6;">
                                                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                                                 role="progressbar" 
                                                                 style="width: {{ max($percent, 2) }}%; background-color: #28a745 !important;" 
                                                                 aria-valuenow="{{ $percent }}" 
                                                                 aria-valuemin="0" 
                                                                 aria-valuemax="100"></div>
                                                        </div>
                                                    <div class="d-flex justify-content-between small text-muted">
                                                        <span>{{ $percent }}% ({{ $completed }}/{{ $total }})</span>
                                                        @if($currentNode)
                                                            <span class="text-truncate ml-2" style="max-width: 120px;" title="Current: {{ $currentNode }}">
                                                                <i class="bi bi-geo-alt"></i> {{ $currentNode }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>{{ $task->created_at->diffForHumans() }}</td>
                                                <td class="text-right">
                                                    <button class="btn btn-sm btn-outline-danger stop-execution-btn" 
                                                            data-task-id="{{ $task->id }}"
                                                            data-workflow-id="{{ $task->workflow_id }}"
                                                            onclick="stopExecution(this)">
                                                        <i class="bi bi-stop-fill mr-1"></i> Stop
                                                    </button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            @else
                                <div class="p-5 text-center text-muted">
                                    <div class="mb-3">
                                        <i class="bi bi-check-circle text-success" style="font-size: 3rem; opacity: 0.5;"></i>
                                    </div>
                                    <h5 class="font-weight-bold">All caught up!</h5>
                                    <p class="mb-0">No pending workflows in the queue.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <div class="row">
                    @if(auth()->user()->role >= 3)
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 shadow-sm border-primary">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="card-title text-primary font-weight-bold"><i class="bi bi-cpu mr-2"></i>
                                            Platform Agent</h5>
                                        <span class="badge badge-primary">System</span>
                                    </div>
                                    <p class="card-text text-muted small">Manage global AI workflows that operate at the
                                        platform level.</p>

                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <span class="badge badge-light text-secondary">
                                            <i class="bi bi-robot"></i> System-Wide
                                        </span>
                                        <a href="{{ route('builder.agent.builder.platform') }}"
                                            class="btn btn-sm btn-primary shadow-sm">
                                            <i class="bi bi-diagram-3"></i> Open Builder
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Website Agents --}}
                    @foreach($websites as $site)
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title font-weight-bold text-truncate">{{ $site->name }} Agent</h5>
                                    <p class="card-text text-muted small text-truncate">{{ $site->domain ?? 'No domain' }}</p>

                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <span class="badge badge-light text-secondary">
                                            <i class="bi bi-globe"></i> Website
                                        </span>
                                        <div class="btn-group">
                                            <a href="{{ route('builder.agent.builder', $site->id) }}"
                                                class="btn btn-sm btn-outline-primary">
                                                <i class="bi bi-diagram-3"></i> Builder
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <hr class="my-5">

                <h4 class="font-weight-bold mb-3">Standalone Workflows</h4>
                @if($workflows->count() > 0)
                    <div class="row">
                        @foreach($workflows as $workflow)
                            <div class="col-md-4 mb-4">
                                <div class="card h-100 shadow-sm border-0 border-left-info"
                                    style="border-left: 4px solid #17a2b8 !important;">
                                    <div class="card-body">
                                        <h5 class="card-title font-weight-bold">{{ $workflow->name }}</h5>
                                        <p class="card-text text-muted small">
                                            Trigger: <span class="badge badge-light border">{{ $workflow->trigger_type }}</span>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center mt-4">
                                            <!-- Toggle Switch -->
                                            <label class="toggle-switch" title="{{ $workflow->is_active ? 'Click to deactivate' : 'Click to activate' }}">
                                                <input type="checkbox" 
                                                       class="workflow-toggle" 
                                                       data-workflow-id="{{ $workflow->id }}"
                                                       {{ $workflow->is_active ? 'checked' : '' }}>
                                                <span class="toggle-slider"></span>
                                                <span class="toggle-label {{ $workflow->is_active ? 'text-success' : 'text-muted' }}">
                                                    {{ $workflow->is_active ? 'Active' : 'Off' }}
                                                </span>
                                            </label>
                                            <div class="btn-group btn-group-sm">
                                                <a href="{{ route('workflows.editor', $workflow->id) }}"
                                                    class="btn btn-outline-primary">
                                                    Edit
                                                </a>
                                                <button type="button" class="btn btn-outline-danger"
                                                    onclick="if(confirm('Are you sure?')) document.getElementById('delete-form-{{ $workflow->id }}').submit()">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                            <form id="delete-form-{{ $workflow->id }}"
                                                action="{{ route('workflows.standalone.destroy', $workflow->id) }}" method="POST"
                                                style="display: none;">
                                                @csrf
                                                @method('DELETE')
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-5 bg-white rounded shadow-sm">
                        <i class="bi bi-diagram-3 text-muted display-4 mb-3"></i>
                        <h4>No Standalone Workflows</h4>
                        <p class="text-muted mb-4">Create workflows that run independently of any website.</p>
                        <button class="btn btn-primary" onclick="openModal('createWorkflowModal')">
                            Create Workflow
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </div>
        </div>
    </div>
</div>

    <!-- Create Modal -->
    <div id="createWorkflowModal" class="custom-modal-overlay" style="display: none;">
        <div class="custom-modal-dialog">
            <form action="{{ route('workflows.standalone.store') }}" method="POST">
                @csrf
                <div class="custom-modal-content">
                    <div class="custom-modal-header">
                        <h5 class="custom-modal-title">New Standalone Workflow</h5>
                        <button type="button" class="custom-modal-close"
                            onclick="closeModal('createWorkflowModal')">&times;</button>
                    </div>
                    <div class="custom-modal-body">
                        <div class="form-group">
                            <label>Name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Data Processor" required>
                        </div>
                        <div class="form-group">
                            <label>Trigger</label>
                            <select name="trigger_type" class="form-control">
                                <option value="manual">Manual Trigger (API)</option>
                                <option value="cron">Scheduled Cron</option>
                                <option value="webhook">External Webhook</option>
                            </select>
                        </div>

                        <div class="form-group mt-3">
                            <label>Start from Template</label>
                            <select name="template" class="form-control">
                                <option value="">Blank Workflow</option>
                                <option value="scraper">Web Scraper</option>
                                <option value="summarizer">Text Summarizer</option>
                                <option value="conversation">Two AI Conversation</option>
                            </select>
                            <small class="text-muted">Templates coming soon!</small>
                        </div>
                    </div>
                    <div class="custom-modal-footer">
                        <button type="button" class="btn btn-secondary"
                            onclick="closeModal('createWorkflowModal')">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create</button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <style>
        .custom-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 1050;
        }

        .custom-modal-dialog {
            width: 90%;
            max-width: 500px;
        }

        .custom-modal-content {
            background: white;
            border-radius: 0.3rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        }

        .custom-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #dee2e6;
        }

        .custom-modal-title {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 500;
        }

        .custom-modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            font-weight: 700;
            line-height: 1;
            color: #000;
            opacity: 0.5;
            cursor: pointer;
            padding: 0;
            width: 1.5rem;
            height: 1.5rem;
        }

        .custom-modal-close:hover {
            opacity: 0.75;
        }

        .custom-modal-body {
            padding: 1rem;
        }

        .custom-modal-footer {
            display: flex;
            justify-content: flex-end;
            gap: 0.5rem;
            padding: 1rem;
            border-top: 1px solid #dee2e6;
        }

        /* Toggle Switch Styles */
        .toggle-switch {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            user-select: none;
        }

        .toggle-switch input {
            display: none;
        }

        .toggle-slider {
            position: relative;
            width: 40px;
            height: 22px;
            background: #ccc;
            border-radius: 22px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .toggle-slider::before {
            content: '';
            position: absolute;
            width: 18px;
            height: 18px;
            background: white;
            border-radius: 50%;
            top: 2px;
            left: 2px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        }

        .toggle-switch input:checked + .toggle-slider {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        }

        .toggle-switch input:checked + .toggle-slider::before {
            transform: translateX(18px);
        }

        .toggle-switch:hover .toggle-slider {
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.2);
        }

        .toggle-label {
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            transition: color 0.3s;
        }

        .toggle-switch.loading .toggle-slider {
            opacity: 0.6;
        }
    </style>

    <script>
        function openModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        }

        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = '';
            }
        }

        // Close modal when clicking outside
        document.addEventListener('click', function (e) {
            if (e.target.classList.contains('custom-modal-overlay')) {
                closeModal(e.target.id);
            }
        });


        // Close modal on ESC key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const openModal = document.querySelector('.custom-modal-overlay[style*="display: flex"]');
                if (openModal) {
                    closeModal(openModal.id);
                }
            }
        });

        // Workflow Toggle Switch Handler
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('workflow-toggle')) {
                const checkbox = e.target;
                const workflowId = checkbox.dataset.workflowId;
                const toggleSwitch = checkbox.closest('.toggle-switch');
                const label = toggleSwitch.querySelector('.toggle-label');
                
                // Add loading state
                toggleSwitch.classList.add('loading');
                checkbox.disabled = true;
                
                fetch(`/workflows/${workflowId}/toggle`, {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update label
                        if (data.is_active) {
                            label.textContent = 'Active';
                            label.classList.remove('text-muted');
                            label.classList.add('text-success');
                            checkbox.checked = true;
                        } else {
                            label.textContent = 'Off';
                            label.classList.remove('text-success');
                            label.classList.add('text-muted');
                            checkbox.checked = false;
                        }
                        
                        // Update title
                        toggleSwitch.title = data.is_active ? 'Click to deactivate' : 'Click to activate';
                    } else {
                        // Revert on failure
                        checkbox.checked = !checkbox.checked;
                        alert('Failed to toggle workflow status');
                    }
                })
                .catch(error => {
                    console.error('Toggle error:', error);
                    checkbox.checked = !checkbox.checked;
                    alert('Error toggling workflow');
                })
                .finally(() => {
                    toggleSwitch.classList.remove('loading');
                    checkbox.disabled = false;
                });
            }
        });

        // Workflow Stop Execution Handler
        function stopExecution(btn) {
            const taskId = btn.dataset.taskId;
            const workflowId = btn.dataset.workflowId;
            
            if (!confirm('Are you sure you want to stop this execution?')) return;
            
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm mr-1"></span> Stopping...';
            
            fetch(`/workflows/${workflowId}/execution/${taskId}/stop`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update UI immediately
                    const row = document.getElementById(`task-row-${taskId}`);
                    if (row) {
                        row.classList.add('table-danger');
                        row.style.opacity = '0.5';
                        btn.parentElement.innerHTML = '<span class="text-danger font-weight-bold">Stopped</span>';
                    }
                } else {
                    alert('Failed to stop execution: ' + (data.error || 'Unknown error'));
                    btn.disabled = false;
                    btn.innerHTML = '<i class="bi bi-stop-fill mr-1"></i> Stop';
                }
            })
            .catch(error => {
                console.error('Stop error:', error);
                alert('Error stopping execution');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-stop-fill mr-1"></i> Stop';
            });
        }

        // Auto-refresh logic for executions
        let refreshInterval = setInterval(function() {
            const container = document.getElementById('executions-table-container');
            if (!container) return;
            
            const spinner = document.querySelector('.refresh-spinner');
            if (spinner) spinner.style.display = 'inline-flex';
            
            fetch(window.location.href)
                .then(response => response.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newTable = doc.getElementById('executions-table-container');
                    if (newTable) {
                        container.innerHTML = newTable.innerHTML;
                    }
                })
                .catch(err => console.error('Refresh failed:', err))
                .finally(() => {
                    if (spinner) spinner.style.display = 'none';
                });
        }, 5000); // Refresh every 5 seconds
    </script>
@endsection