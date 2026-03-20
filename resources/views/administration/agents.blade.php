<div>
    <h1>AI Agents</h1>
    <p class="text-muted">Select a website to build and manage its AI Agents.</p>

    <div class="row mt-4">
        {{-- Platform Agent --}}
        <div class="col-md-4 mb-3">
            <div class="card h-100 shadow-sm border-primary">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h5 class="card-title text-primary font-weight-bold"><i class="bi bi-cpu mr-2"></i> Platform
                            Agent</h5>
                        <span class="badge badge-primary">System</span>
                    </div>
                    <p class="card-text text-muted small">Manage global AI workflows that operate at the platform level.
                    </p>

                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <span class="badge badge-light text-secondary">
                            <i class="bi bi-robot"></i> System-Wide
                        </span>
                        <div class="btn-group">
                            <a href="{{ route('builder.agent.builder.platform') }}"
                                class="btn btn-sm btn-primary shadow-sm">
                                <i class="bi bi-diagram-3"></i> Open Builder
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Standalone Workflows --}}
        <div class="col-12 mt-4 mb-3">
            <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                <h5 class="font-weight-bold mb-0">Standalone Workflows</h5>
                <button class="btn btn-primary btn-sm" onclick="openWorkflowModal()">
                    <i class="bi bi-plus-lg mr-1"></i> New Workflow
                </button>
            </div>

            @if($workflows->count() > 0)
                <div class="row">
                    @foreach($workflows as $workflow)
                        <div class="col-md-4 mb-3">
                            <div class="card h-100 shadow-sm border-info" style="border-left: 4px solid #17a2b8 !important;">
                                <div class="card-body">
                                    <h5 class="card-title font-weight-bold">{{ $workflow->name }}</h5>
                                    <p class="card-text text-muted small">
                                        Trigger: <span class="badge badge-light border">{{ $workflow->trigger_type }}</span>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center mt-3">
                                        <span class="badge {{ $workflow->is_active ? 'badge-success' : 'badge-secondary' }}">
                                            {{ $workflow->is_active ? 'Active' : 'Inactive' }}
                                        </span>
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
                <p class="text-muted small">No standalone workflows created yet.</p>
            @endif
        </div>

        <div class="col-12 mt-2 border-bottom pb-2 mb-3">
            <h5 class="font-weight-bold mb-0">Website Agents</h5>
        </div>

        @forelse($websites as $site)
            <div class="col-md-4 mb-3">
                <div class="card h-100 shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title">{{ $site->name ?? 'Website #' . $site->id }}</h5>
                        <p class="card-text text-muted small">{{ $site->domain ?? 'No domain' }}</p>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="badge badge-light text-secondary">
                                <i class="bi bi-robot"></i> Agents Ready
                            </span>
                            <div class="btn-group">
                                <a href="{{ route('builder.agent.builder', $site->id) }}" class="btn btn-sm btn-primary">
                                    <i class="bi bi-diagram-3"></i> Open Builder
                                </a>
                                <button type="button" class="btn btn-sm btn-primary dropdown-toggle dropdown-toggle-split"
                                    data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <span class="sr-only">Toggle Dropdown</span>
                                </button>
                                <div class="dropdown-menu dropdown-menu-right">
                                    <h6 class="dropdown-header">Start with Template</h6>
                                    <a class="dropdown-item"
                                        href="{{ route('builder.agent.builder', $site->id) }}?template=basic_qa">
                                        <i class="bi bi-chat-quote mr-2"></i> Basic Q&A
                                    </a>
                                    <a class="dropdown-item"
                                        href="{{ route('builder.agent.builder', $site->id) }}?template=support_triage">
                                        <i class="bi bi-life-preserver mr-2"></i> Support Triage
                                    </a>
                                    <a class="dropdown-item"
                                        href="{{ route('builder.agent.builder', $site->id) }}?template=scheduled_summary">
                                        <i class="bi bi-clock-history mr-2"></i> News Summary
                                    </a>
                                    <a class="dropdown-item"
                                        href="{{ route('builder.agent.builder', $site->id) }}?template=news_automator">
                                        <i class="bi bi-globe mr-2"></i> News & Translate
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info">
                    No websites found. Please create a website first to add an agent.
                </div>
            </div>
        @endforelse
    </div>

    <!-- Template Preview Section (Optional) -->
    <div class="mt-5">
        <h4>Available Templates</h4>
        <div class="row">
            <div class="col-md-3">
                <div class="card border-0 bg-light">
                    <div class="card-body text-center">
                        <i class="bi bi-chat-quote display-4 text-primary mb-2"></i>
                        <h6>Basic Q&A</h6>
                        <small class="text-muted">Simple chatbot flow</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 bg-light">
                    <div class="card-body text-center">
                        <i class="bi bi-life-preserver display-4 text-success mb-2"></i>
                        <h6>Support Triage</h6>
                        <small class="text-muted">Auto-route tickets</small>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-0 bg-light">
                    <div class="card-body text-center">
                        <i class="bi bi-clock-history display-4 text-warning mb-2"></i>
                        <h6>News Summary</h6>
                        <small class="text-muted">Scheduled digest</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Custom Vanilla JS Modal -->
    <div id="createWorkflowModal" class="custom-modal-overlay" style="display: none;">
        <div class="custom-modal-dialog">
            <form action="{{ route('workflows.standalone.store') }}" method="POST">
                @csrf
                <div class="modal-content border-0 shadow-lg">
                    <div class="modal-header">
                        <h5 class="modal-title font-weight-bold">New Standalone Workflow</h5>
                        <button type="button" class="close-btn" onclick="closeWorkflowModal()">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="font-weight-bold small text-muted text-uppercase">Name</label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Data Processor"
                                required>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold small text-muted text-uppercase">Trigger</label>
                            <select name="trigger_type" class="form-control">
                                <option value="manual">Manual Trigger (API)</option>
                                <option value="cron">Scheduled Cron</option>
                                <option value="webhook">External Webhook</option>
                            </select>
                        </div>

                        <div class="form-group mt-3">
                            <label class="font-weight-bold small text-muted text-uppercase">Start from Template</label>
                            <select name="template" class="form-control">
                                <option value="">Blank Workflow</option>
                                <option value="scraper">Web Scraper</option>
                                <option value="summarizer">Text Summarizer</option>
                                <option value="conversation">Two AI Conversation</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary mr-2"
                            onclick="closeWorkflowModal()">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create Workflow</button>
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
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(2px);
        }

        .custom-modal-dialog {
            background: white;
            width: 100%;
            max-width: 500px;
            border-radius: 8px;
            overflow: hidden;
            animation: slideIn 0.2s ease-out;
        }

        .close-btn {
            background: none;
            border: none;
            font-size: 1.5rem;
            line-height: 1;
            cursor: pointer;
            color: #666;
        }

        .close-btn:hover {
            color: #000;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
    </style>

    <script>
        function openWorkflowModal() {
            document.getElementById('createWorkflowModal').style.display = 'flex';
        }

        function closeWorkflowModal() {
            document.getElementById('createWorkflowModal').style.display = 'none';
        }

        // Close on click outside
        document.getElementById('createWorkflowModal').addEventListener('click', function (e) {
            if (e.target === this) {
                closeWorkflowModal();
            }
        });
    </script>
</div>