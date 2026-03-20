@extends('layouts.editor')

@php
    $pageTitle = isset($website) ? 'AI Agent Builder - ' . $website->name : 'Workflow Editor - ' . $workflow->name;
    $isBuilder = isset($website);

    // Unified Header Data
    $backUrl = route('workflows.standalone.index');

    if ($isBuilder) {
        $editorTitle = $website->name . ' Agent';
        $badgeText = 'Linked to ' . $website->name;
        $badgeClass = 'badge-info';
    } else {
        $editorTitle = $workflow->name;
        $badgeText = $workflow->trigger_type;
        $badgeClass = 'badge-light border';
    }
@endphp

@section('title', $pageTitle)

@section('topbar')
    <div class="d-flex align-items-center justify-content-between w-100 px-3">
        <div class="d-flex align-items-center">
            <button class="btn btn-sm btn-light mr-2 border" onclick="toggleLeftSidebar()" title="Toggle Sidebar">
                <i class="bi bi-layout-sidebar"></i>
            </button>
            <a href="{{ $backUrl }}" class="btn btn-sm btn-outline-secondary mr-3" title="Back to Workflows">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h5 class="font-weight-bold">{{ $editorTitle }}</h5>
            <span class="badge {{ $badgeClass }} ml-2">{{ $badgeText }}</span>

            @if($isBuilder && $website->id !== 'platform')
                <a href="{{ route('sites.settings', $website->id) }}" class="btn btn-sm btn-link text-muted ml-2"
                    title="Website Settings">
                    <i class="bi bi-gear-fill"></i>
                </a>
            @endif
        </div>

        <div class="d-flex align-items-center">
            {{-- Queue Button (Opens Monitor Tab) --}}
            @php
                $pendingCount = $tasks ? $tasks->whereIn('status', ['pending', 'processing'])->count() : 0;
             @endphp
            @if($pendingCount > 0)
                <button type="button" class="btn btn-sm btn-warning mr-2 shadow-sm"
                    onclick="document.getElementById('monitor-tab').click()">
                    <i class="bi bi-hourglass-split"></i> {{ $pendingCount }}
                </button>
            @endif

            <button class="btn btn-sm btn-success mr-2" id="btn-run-agent">
                <span class="run-spinner spinner-border spinner-border-sm"></span>
                <span class="run-text"><i class="bi bi-play-fill"></i> Run</span>
            </button>
            <button class="btn btn-sm btn-danger mr-2 d-none" id="btn-stop-agent">
                <span class="stop-spinner spinner-border spinner-border-sm d-none"></span>
                <span class="stop-text"><i class="bi bi-stop-circle-fill"></i> Stop</span>
            </button>
            {{-- Save --}}
            <button class="btn btn-sm btn-primary" id="btn-save-agent">
                Save <span id="save-indicator" class="spinner-border spinner-border-sm ml-1 d-none" role="status"></span>
            </button>
        </div>
    </div>
@endsection

@section('left-sidebar')
    <style>
        .workflow-sidebar {
            background: linear-gradient(180deg, #fafbfc 0%, #f1f3f5 100%);
            height: 100%;
        }

        .workflow-sidebar-header {
            padding: 1rem 1.25rem;
            margin: -1rem -1rem 1rem -1rem;
            border-radius: 0;
        }

        .workflow-sidebar-header h6 {
            margin: 0;
            font-size: 0.75rem;
            letter-spacing: 1.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .workflow-sidebar-header i {
            font-size: 1rem;
            opacity: 0.8;
        }

        .node-category {
            margin-bottom: 1.5rem;
        }

        .node-category-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.65rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #6c757d;
            margin-bottom: 0.75rem;
            padding-left: 0.25rem;
        }

        .node-category-label::after {
            content: '';
            flex: 1;
            height: 1px;
            background: linear-gradient(90deg, #dee2e6 0%, transparent 100%);
        }

        .node-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.625rem 0.75rem;
            margin-bottom: 0.375rem;
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 10px;
            cursor: grab;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        }

        .node-item:hover {
            transform: translateX(4px);
            border-color: #dee2e6;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .node-item:active {
            transform: scale(0.98);
            cursor: grabbing;
        }

        .node-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
        }

        .node-icon.trigger {
            background: linear-gradient(135deg, #fff3cd 0%, #ffeeba 100%);
            color: #856404;
        }

        .node-icon.data {
            background: linear-gradient(135deg, #cce5ff 0%, #b8daff 100%);
            color: #004085;
        }

        .node-icon.ai {
            background: linear-gradient(135deg, #e2d5f8 0%, #d4c4f0 100%);
            color: #6f42c1;
        }

        .node-icon.output {
            background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
            color: #155724;
        }

        .node-icon.logic {
            background: linear-gradient(135deg, #fce4ec 0%, #f8bbd9 100%);
            color: #c2185b;
        }

        .node-icon.integration {
            background: linear-gradient(135deg, #e1f5fe 0%, #b3e5fc 100%);
            color: #0277bd;
        }

        .node-info {
            flex: 1;
            min-width: 0;
        }

        .node-name {
            font-size: 0.8rem;
            font-weight: 600;
            color: #212529;
            margin-bottom: 0.125rem;
        }

        .node-desc {
            font-size: 0.65rem;
            color: #868e96;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .node-badge {
            font-size: 0.55rem;
            padding: 0.15rem 0.4rem;
            border-radius: 4px;
            background: #f1f3f5;
            color: #868e96;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Dark Mode Overrides */
        [data-theme="dark"] {
            --node-bg: #252830;
            --node-border: #3a3b3c;
            --node-header-bg: #1e1e2d;
            --connection-color: #6c757d;
        }

        [data-theme="dark"] .workflow-sidebar {
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            border-right: 1px solid #3a3b3c;
        }

        [data-theme="dark"] .node-category-label {
            color: #b0b3b8;
        }

        [data-theme="dark"] .node-category-label::after {
            background: linear-gradient(90deg, #3a3b3c 0%, transparent 100%);
        }

        /* Sidebar Draggable Items */
        [data-theme="dark"] .node-item {
            background-color: #252830;
            border-color: #3a3b3c;
            color: #e4e6eb;
        }

        [data-theme="dark"] .node-item:hover {
            border-color: #6c757d;
            background-color: #2d313a;
        }

        [data-theme="dark"] .node-name {
            color: #e4e6eb;
        }

        [data-theme="dark"] .node-desc {
            color: #b0b3b8;
        }

        [data-theme="dark"] .node-badge {
            background-color: #3a3b3c;
            color: #d1d5db;
        }

        /* Canvas */
        [data-theme="dark"] .workflow-canvas-bg {
            background-color: #0d1117;
            background-image: radial-gradient(#3a3b3c 1px, transparent 1px);
        }

        [data-theme="dark"] .aw-tab {
            color: #b0b3b8;
        }

        [data-theme="dark"] .aw-tab:hover {
            color: #e4e6eb;
            background: rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .aw-tab.active,
        [data-theme="dark"] .aw-tab[aria-selected="true"] {
            background: #252830;
            color: #ffffff;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
        }
    </style>

    <div class="workflow-sidebar p-3">
        <div class="workflow-sidebar-header">
            <h6><i class="bi bi-grid-3x3-gap"></i> WORKFLOW NODES</h6>
        </div>

        <!-- Triggers -->
        <div class="node-category">
            <div class="node-category-label">⚡ Triggers</div>
            <div class="node-item" draggable="true" data-type="trigger" data-label="Webhook">
                <div class="node-icon trigger"><i class="bi bi-lightning-charge-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Webhook</div>
                    <div class="node-desc">External HTTP trigger</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="trigger" data-label="Schedule">
                <div class="node-icon trigger"><i class="bi bi-clock-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Schedule</div>
                    <div class="node-desc">Cron-based timing</div>
                </div>
            </div>
        </div>

        <!-- Data & Fetch -->
        <div class="node-category">
            <div class="node-category-label">📊 Data & Fetch</div>
            <div class="node-item" draggable="true" data-type="action" data-label="Web Search">
                <div class="node-icon data"><i class="bi bi-search"></i></div>
                <div class="node-info">
                    <div class="node-name">Web Search</div>
                    <div class="node-desc">DuckDuckGo search</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="HTTP Request">
                <div class="node-icon data"><i class="bi bi-arrow-left-right"></i></div>
                <div class="node-info">
                    <div class="node-name">HTTP Request</div>
                    <div class="node-desc">API calls & webhooks</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="URL Scraper">
                <div class="node-icon data"><i class="bi bi-globe2"></i></div>
                <div class="node-info">
                    <div class="node-name">URL Scraper</div>
                    <div class="node-desc">Extract web content</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Database Query">
                <div class="node-icon data"><i class="bi bi-database-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Database</div>
                    <div class="node-desc">CRUD operations</div>
                </div>
            </div>
        </div>

        <!-- AI & Processing -->
        <div class="node-category">
            <div class="node-category-label">🤖 AI & Processing</div>
            <div class="node-item" draggable="true" data-type="action" data-label="AI Generation">
                <div class="node-icon ai"><i class="bi bi-stars"></i></div>
                <div class="node-info">
                    <div class="node-name">AI Generation</div>
                    <div class="node-desc">LLM text generation</div>
                </div>
                <span class="node-badge">Popular</span>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="JSON Parser">
                <div class="node-icon ai"><i class="bi bi-braces"></i></div>
                <div class="node-info">
                    <div class="node-name">JSON Parser</div>
                    <div class="node-desc">Parse & extract data</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Data Transform">
                <div class="node-icon ai"><i class="bi bi-shuffle"></i></div>
                <div class="node-info">
                    <div class="node-name">Transform</div>
                    <div class="node-desc">Map & reshape data</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Code Execution">
                <div class="node-icon ai"><i class="bi bi-code-slash"></i></div>
                <div class="node-info">
                    <div class="node-name">Code Block</div>
                    <div class="node-desc">Python execution</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Audio Generate">
                <div class="node-icon ai"><i class="bi bi-soundwave"></i></div>
                <div class="node-info">
                    <div class="node-name">Audio Generate</div>
                    <div class="node-desc">Text-to-Speech TTS</div>
                </div>
                <span class="node-badge">New</span>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Translate Content">
                <div class="node-icon ai"><i class="bi bi-translate"></i></div>
                <div class="node-info">
                    <div class="node-name">Translate Content</div>
                    <div class="node-desc">AI Multi-lingual Translation</div>
                </div>
            </div>
        </div>

        <!-- Logic & Flow -->
        <div class="node-category">
            <div class="node-category-label">🔀 Logic & Flow</div>
            <div class="node-item" draggable="true" data-type="action" data-label="Conditional">
                <div class="node-icon logic"><i class="bi bi-signpost-split-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Conditional</div>
                    <div class="node-desc">IF/ELSE branching</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Filter">
                <div class="node-icon logic"><i class="bi bi-funnel-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Filter</div>
                    <div class="node-desc">Filter array items</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="For Loop">
                <div class="node-icon logic"><i class="bi bi-arrow-repeat"></i></div>
                <div class="node-info">
                    <div class="node-name">For Loop</div>
                    <div class="node-desc">Iterate over array</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Delay">
                <div class="node-icon logic"><i class="bi bi-hourglass-split"></i></div>
                <div class="node-info">
                    <div class="node-name">Delay</div>
                    <div class="node-desc">Wait between steps</div>
                </div>
            </div>
        </div>

        <!-- Outputs & Integrations -->
        <div class="node-category">
            <div class="node-category-label">📤 Outputs & System</div>
            <div class="node-item" draggable="true" data-type="action" data-label="Create Article">
                <div class="node-icon output"><i class="bi bi-file-earmark-richtext-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Create Article</div>
                    <div class="node-desc">Save to CMS</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Send Email">
                <div class="node-icon output"><i class="bi bi-envelope-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Send Email</div>
                    <div class="node-desc">SMTP delivery</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Webhook POST">
                <div class="node-icon output"><i class="bi bi-send-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Webhook POST</div>
                    <div class="node-desc">Send to external URL</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Artisan Command">
                <div class="node-icon output text-warning"><i class="bi bi-terminal-fill"></i></div>
                <div class="node-info">
                    <div class="node-name">Artisan Command</div>
                    <div class="node-desc">Laravel CLI Command</div>
                </div>
            </div>
        </div>

        <!-- Messaging Integrations -->
        <div class="node-category">
            <div class="node-category-label">💬 Messaging</div>
            <div class="node-item" draggable="true" data-type="action" data-label="Slack Message">
                <div class="node-icon integration"><i class="bi bi-slack"></i></div>
                <div class="node-info">
                    <div class="node-name">Slack</div>
                    <div class="node-desc">Send to channel</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Discord Message">
                <div class="node-icon integration"><i class="bi bi-discord"></i></div>
                <div class="node-info">
                    <div class="node-name">Discord</div>
                    <div class="node-desc">Webhook message</div>
                </div>
            </div>
            <div class="node-item" draggable="true" data-type="action" data-label="Telegram Message">
                <div class="node-icon integration"><i class="bi bi-telegram"></i></div>
                <div class="node-info">
                    <div class="node-name">Telegram</div>
                    <div class="node-desc">Bot message</div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('canvas')
    <!-- Pass backend data to JS -->
    <div id="agent-builder-data" data-csrf-token="{{ csrf_token() }}" @if(isset($website))
    data-website-id="{{ $website->id }}" @endif></div>

    <!-- Infinite Canvas Container -->
    <div id="agent-canvas-container" class="w-100 h-100 overflow-hidden workflow-canvas-bg"
        style="position: relative; min-height: 800px;">

        <!-- SVG Layer for interactions/lines -->
        <svg id="connections-layer" width="100%" height="100%"
            style="position: absolute; top: 0; left: 0; pointer-events: none; z-index: 0; overflow: visible; transform-origin: top left;">
            <!-- Connection lines will be drawn here -->
        </svg>

        <!-- Transform Container (Pan/Zoom) -->
        <div id="agent-nodes-layer"
            style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; transform-origin: top left;">
            <!-- Nodes will be appended here -->
        </div>
    </div>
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
                <a class="aw-tab" id="ai-tab" data-toggle="tab" href="#ai-panel" role="tab"
                    aria-selected="false">Assistant</a>
            </div>
        </div>

        <!-- Tab Content -->
        <div class="tab-content flex-grow-1 overflow-hidden position-relative">
            <!-- Settings Panel -->
            <div class="tab-pane fade show active h-100 overflow-auto p-3" id="settings-panel" role="tabpanel">
                <div id="node-settings-placeholder" class="text-center text-muted mt-5">
                    <p>Select a node to configure settings.</p>
                </div>
                <div id="node-settings-content" class="d-none">
                    <!-- Dynamic Settings Form -->
                    <h6 class="font-weight-bold mb-3" id="setting-node-title">Node Title</h6>
                    <div class="form-group">
                        <label class="small text-muted">Label</label>
                        <input type="text" class="form-control form-control-sm" id="setting-node-label">
                    </div>

                    <!-- AI Model Selector (Hidden by default, shown for AI nodes) -->
                    <div class="form-group d-none" id="setting-model-group">
                        <label class="small text-muted">AI Model</label>
                        <select class="form-control form-control-sm mb-2" id="setting-node-model">
                            <option value="gemma3:latest">Gemma 3 (Default)</option>
                            <option value="qwen3:0.6b">Qwen 3 (Fast)</option>
                            <option value="llama2:latest">Llama 2</option>
                            <option value="mistral:latest">Mistral</option>
                        </select>
                        <label class="small text-muted">System Prompt <small class="text-info">(optional)</small></label>
                        <textarea class="form-control form-control-sm" id="setting-node-ai-prompt" rows="3"
                            placeholder="e.g., 'You are a helpful assistant that summarizes content.' Data from previous nodes will be automatically included as context."></textarea>
                        <small class="form-text text-muted">💡 Leave empty to use data from previous nodes as-is, or add
                            custom instructions here.</small>
                    </div>
                    <!-- Schedule Settings -->
                    <div class="form-group d-none" id="setting-schedule-group">
                        <label class="small text-muted">Schedule (Cron)</label>
                        <input type="text" class="form-control form-control-sm" id="setting-node-schedule"
                            placeholder="e.g. 0 8 * * *">
                        <small class="form-text text-muted">Standard cron expression.</small>
                    </div>

                    <!-- Email Settings -->
                    <div class="d-none" id="setting-email-group">
                        <div class="form-group">
                            <label class="small text-muted">Provider</label>
                            <select class="form-control form-control-sm" id="setting-node-email-provider">
                                <option value="system">System Default</option>
                                <option value="smtp">Custom SMTP</option>
                            </select>
                        </div>
                        <div id="setting-email-smtp-fields" class="d-none mb-2 pl-2 border-left">
                            <input type="text" class="form-control form-control-sm mb-1" id="setting-node-email-smtp-host"
                                placeholder="SMTP Host (e.g. smtp.gmail.com)">
                            <input type="text" class="form-control form-control-sm mb-1" id="setting-node-email-smtp-port"
                                placeholder="Port (e.g. 587)">
                            <input type="text" class="form-control form-control-sm mb-1" id="setting-node-email-smtp-user"
                                placeholder="Username">
                            <input type="password" class="form-control form-control-sm mb-1"
                                id="setting-node-email-smtp-pass" placeholder="Password">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">To Email</label>
                            <input type="email" class="form-control form-control-sm" id="setting-node-email-to"
                                placeholder="recipient@example.com">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Subject</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-email-subject">
                        </div>
                    </div>

                    <!-- Webhook Settings -->
                    <div class="form-group d-none" id="setting-webhook-group">
                        <label class="small text-muted">Webhook URL</label>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="setting-node-webhook-url" readonly
                                value="https://api.immune.app/hooks/..." disabled>
                            <div class="input-group-append">
                                <button class="btn btn-outline-secondary" type="button"><i
                                        class="bi bi-clipboard"></i></button>
                            </div>
                        </div>
                        <small class="form-text text-muted">Send POST requests to this URL to trigger.</small>
                    </div>

                    <div class="form-group d-none" id="setting-search-group">
                        <label class="small text-muted">Search Query</label>
                        <input type="text" class="form-control form-control-sm" id="setting-node-search-query"
                            placeholder="e.g. latest tech news">
                        <small class="form-text text-muted">Leave empty to use input from previous node.</small>

                        <div class="row mt-2">
                            <div class="col-6">
                                <label class="small text-muted">Time Limit</label>
                                <select class="form-control form-control-sm" id="setting-node-search-timelimit">
                                    <option value="">Anytime</option>
                                    <option value="d">Past Day</option>
                                    <option value="w">Past Week</option>
                                    <option value="m">Past Month</option>
                                    <option value="y">Past Year</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="small text-muted">Region</label>
                                <input type="text" class="form-control form-control-sm" id="setting-node-search-region"
                                    placeholder="e.g. us-en">
                            </div>
                        </div>
                        <div class="row mt-2">
                            <div class="col-6">
                                <label class="small text-muted">Max Results</label>
                                <input type="number" class="form-control form-control-sm"
                                    id="setting-node-search-max-results" value="10" min="1" max="50">
                            </div>
                            <div class="col-6">
                                <label class="small text-muted">Safe Search</label>
                                <select class="form-control form-control-sm" id="setting-node-search-safesearch">
                                    <option value="moderate">Moderate</option>
                                    <option value="strict">Strict</option>
                                    <option value="off">Off</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- For Loop Settings -->
                    <div class="form-group d-none" id="setting-for-loop-group">
                        <label class="small text-muted">Array Field to Iterate</label>
                        <input type="text" class="form-control form-control-sm mb-2" id="setting-node-for-loop-array"
                            placeholder="e.g. @{{results}}">

                        <label class="small text-muted">Item Variable Name</label>
                        <input type="text" class="form-control form-control-sm mb-2" id="setting-node-for-loop-item"
                            placeholder="e.g. item">
                        <small class="form-text text-muted">Connected nodes can access the item using this variable
                            name.</small>
                    </div>

                    <!-- Scraper Settings -->
                    <div class="form-group d-none" id="setting-scraper-group">
                        <label class="small text-muted">Target URL</label>
                        <input type="text" class="form-control form-control-sm" id="setting-node-scraper-url"
                            placeholder="https://example.com">
                        <small class="form-text text-muted">Leave empty to use input from previous node.</small>

                        <div class="form-group mt-2">
                            <label class="small text-muted">User Agent</label>
                            <select class="form-control form-control-sm" id="setting-node-scraper-ua">
                                <option value="default">Default (Bot)</option>
                                <option value="browser">Browser (Chrome)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Timeout (sec)</label>
                            <input type="number" class="form-control form-control-sm" id="setting-node-scraper-timeout"
                                value="10" min="1" max="60">
                        </div>
                    </div>

                    <!-- Utility Settings -->
                    <div class="form-group d-none" id="setting-utility-group">
                        <label class="small text-muted">Server Command</label>
                        <input type="text" class="form-control form-control-sm" id="setting-node-utility-command"
                            placeholder="e.g. php artisan import:something">
                        <small class="form-text text-muted">Command to execute on the server.</small>
                    </div>

                    <!-- Artisan Settings -->
                    <div class="form-group d-none" id="setting-artisan-group">
                        <label class="small text-muted">Artisan Command</label>
                        <input type="text" class="form-control form-control-sm" id="setting-node-artisan-command"
                            placeholder="e.g. import:articles">
                        <small class="form-text text-muted mt-2">Arguments (Optional)</small>
                        <input type="text" class="form-control form-control-sm" id="setting-node-artisan-args"
                            placeholder="e.g. --force --url=@{{url}}">
                        <small class="form-text text-muted">Supports <code>@{{variable}}</code> substitution from previous
                            nodes.</small>
                    </div>

                    <!-- Translate Settings -->
                    <div class="d-none" id="setting-translate-group">
                        <div class="form-group">
                            <label class="small text-muted">Source Language</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-translate-source-lang"
                                placeholder="e.g. en">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Target Languages</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-translate-target-langs"
                                placeholder="e.g. fr,es,de,it">
                            <small class="form-text text-muted">Comma-separated list of target languages.</small>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Article Title (Optional)</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-translate-title"
                                placeholder="Leave empty if not applicable">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Article ID (Optional)</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-translate-article-id"
                                placeholder="e.g. @{{article_id}}">
                            <small class="form-text text-muted">Triggers auto-save to database if provided.</small>
                        </div>
                    </div>

                    <!-- Create Article Settings -->
                    <div class="d-none" id="setting-article-group">
                        <div class="form-group">
                            <label class="small text-muted">Article Title</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-article-title"
                                placeholder="Auto-generated if empty">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Language (Locale)</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-article-locale"
                                placeholder="e.g. en, es, fr" value="en">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Article Status</label>
                            <select class="form-control form-control-sm" id="setting-node-article-status">
                                <option value="draft">Draft</option>
                                <option value="published">Published</option>
                            </select>
                        </div>
                    </div>

                    <!-- HTTP Request Settings -->
                    <div class="d-none" id="setting-http-group">
                        <div class="form-group">
                            <label class="small text-muted">HTTP Method</label>
                            <select class="form-control form-control-sm" id="setting-node-http-method">
                                <option value="GET">GET</option>
                                <option value="POST">POST</option>
                                <option value="PUT">PUT</option>
                                <option value="DELETE">DELETE</option>
                                <option value="PATCH">PATCH</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">URL</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-http-url"
                                placeholder="https://api.example.com/endpoint">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Headers (JSON)</label>
                            <textarea class="form-control form-control-sm" id="setting-node-http-headers" rows="2"
                                placeholder='{"Content-Type": "application/json"}'></textarea>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Body (for POST/PUT)</label>
                            <textarea class="form-control form-control-sm" id="setting-node-http-body" rows="3"
                                placeholder="Leave empty to use input from previous node"></textarea>
                        </div>
                    </div>

                    <!-- Delay Settings -->
                    <div class="form-group d-none" id="setting-delay-group">
                        <label class="small text-muted">Delay Duration (seconds)</label>
                        <input type="number" class="form-control form-control-sm" id="setting-node-delay-seconds" value="5"
                            min="1" max="300">
                        <small class="form-text text-muted">Maximum 300 seconds (5 minutes)</small>
                    </div>

                    <!-- Conditional Settings -->
                    <div class="d-none" id="setting-conditional-group">
                        <div class="form-group">
                            <label class="small text-muted">Field to Check</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-condition-field"
                                placeholder="e.g. status, count, value">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Operator</label>
                            <select class="form-control form-control-sm" id="setting-node-condition-operator">
                                <option value="==">Equals (==)</option>
                                <option value="!=">Not Equals (!=)</option>
                                <option value=">">Greater Than (>)</option>
                                <option value="<">Less Than (<)< /option>
                                <option value=">=">Greater or Equal (>=)</option>
                                <option value="<=">Less or Equal (<=)< /option>
                                <option value="contains">Contains</option>
                                <option value="exists">Exists</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Value to Compare</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-condition-value"
                                placeholder="e.g. success, 10, true">
                        </div>
                    </div>

                    <div class="form-group mb-4 pb-3 border-bottom">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="setting-continue-on-error">
                            <label class="custom-control-label small text-muted font-weight-bold"
                                for="setting-continue-on-error">Continue on Error</label>
                        </div>
                        <small class="form-text text-muted">If this node fails, the workflow will continue executing instead
                            of aborting.</small>
                    </div>

                    <!-- Data Transform Settings -->
                    <div class="form-group d-none" id="setting-transform-group">
                        <label class="small text-muted">Transform Rules (JSON)</label>
                        <textarea class="form-control form-control-sm" id="setting-node-transform-rules" rows="6"
                            placeholder='{&#10;  "new_title": "@{{node_1.title}}",&#10;  "summary": "@{{node_2.response}}"&#10;}'></textarea>
                        <small class="form-text text-muted">Map input fields to output fields using strict JSON. Use
                            <code>@{{node_title.field}}</code> or <code>@{{field}}</code> to extract values.</small>
                    </div>

                    <!-- Switch Node Settings -->
                    <div class="d-none" id="setting-switch-group">
                        <div class="form-group">
                            <label class="small text-muted">Routing Rules (JSON Array)</label>
                            <textarea class="form-control form-control-sm font-monospace" id="setting-node-switch-rules"
                                rows="5"
                                placeholder='[{"field": "@{{node_1.result}}", "operator": "==", "value": "success"}]'
                                style="font-size: 11px;"></textarea>
                            <small class="form-text text-muted">Each rule evaluates into a distinct branch. Data routes to
                                the <b>first</b> matched branch.</small>
                        </div>
                    </div>

                    <!-- Code Execution Settings -->
                    <div class="d-none" id="setting-code-group">
                        <div class="form-group">
                            <label class="small text-muted">Language</label>
                            <select class="form-control form-control-sm" id="setting-node-code-language">
                                <option value="python">Python</option>
                                <option value="javascript" disabled>JavaScript (Coming Soon)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Code Snippet</label>
                            <textarea class="form-control form-control-sm font-monospace" id="setting-node-code-snippet"
                                rows="6"
                                placeholder="# Access input via input_data&#10;# Set output via result&#10;result = {'message': 'Hello World'}"
                                style="font-size: 11px;"></textarea>
                            <small class="form-text text-muted">⚠️ Restricted execution environment</small>
                        </div>
                    </div>

                    <!-- Webhook POST Settings -->
                    <div class="d-none" id="setting-webhookpost-group">
                        <div class="form-group">
                            <label class="small text-muted">Webhook URL</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-webhook-post-url"
                                placeholder="https://hooks.example.com/...">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Payload (JSON)</label>
                            <textarea class="form-control form-control-sm" id="setting-node-webhook-payload" rows="3"
                                placeholder='{"event": "workflow_complete"}'></textarea>
                            <small class="form-text text-muted">Leave empty to send previous node output</small>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Headers (JSON)</label>
                            <textarea class="form-control form-control-sm" id="setting-node-webhook-post-headers" rows="2"
                                placeholder='{"Authorization": "Bearer token"}'></textarea>
                        </div>
                    </div>

                    <!-- Slack Message Settings -->
                    <div class="d-none" id="setting-slack-group">
                        <div class="form-group">
                            <label class="small text-muted">Slack Webhook URL</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-slack-webhook"
                                placeholder="https://hooks.slack.com/services/...">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Channel (optional)</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-slack-channel"
                                placeholder="#general">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Message</label>
                            <textarea class="form-control form-control-sm" id="setting-node-slack-message" rows="3"
                                placeholder="Leave empty to use input from previous node"></textarea>
                        </div>
                    </div>

                    <!-- Discord Message Settings -->
                    <div class="d-none" id="setting-discord-group">
                        <div class="form-group">
                            <label class="small text-muted">Discord Webhook URL</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-discord-webhook"
                                placeholder="https://discord.com/api/webhooks/...">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Bot Username</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-discord-username"
                                value="Workflow Bot">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Message</label>
                            <textarea class="form-control form-control-sm" id="setting-node-discord-message" rows="3"
                                placeholder="Leave empty to use input from previous node"></textarea>
                        </div>
                    </div>

                    <!-- JSON Parser Settings -->
                    <div class="form-group d-none" id="setting-json-group">
                        <label class="small text-muted">JSONPath (optional)</label>
                        <input type="text" class="form-control form-control-sm" id="setting-node-json-path"
                            placeholder="e.g. results[0].title">
                        <small class="form-text text-muted">Extract specific value from JSON</small>
                    </div>

                    <!-- Filter Settings -->
                    <div class="d-none" id="setting-filter-group">
                        <div class="form-group">
                            <label class="small text-muted">Filter Field</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-filter-field"
                                placeholder="e.g. title, status, count">
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Operator</label>
                            <select class="form-control form-control-sm" id="setting-node-filter-operator">
                                <option value="contains">Contains</option>
                                <option value="==">Equals</option>
                                <option value="!=">Not Equals</option>
                                <option value=">">Greater Than</option>
                                <option value="<">Less Than</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="small text-muted">Filter Value</label>
                            <input type="text" class="form-control form-control-sm" id="setting-node-filter-value"
                                placeholder="e.g. technology, active">
                        </div>
                    </div>

                    <!-- Connection Settings Panel (shown when a connection line is selected) -->
                    <div id="connection-settings-content" class="d-none">
                        <h6 class="font-weight-bold mb-3" id="conn-settings-title">Connection Settings</h6>

                        <div class="alert alert-info small py-2">
                            <i class="bi bi-info-circle"></i> Configure which data passes between nodes
                        </div>

                        <div class="form-group">
                            <label class="small text-muted">Source Field (Output)</label>
                            <select class="form-control form-control-sm" id="conn-source-field">
                                <option value="*">All Data (*)</option>
                                <option value="response">response</option>
                                <option value="content">content</option>
                                <option value="results">results</option>
                                <option value="url">url</option>
                                <option value="title">title</option>
                                <option value="text">text</option>
                            </select>
                            <small class="form-text text-muted">Which field from the source node output</small>
                        </div>

                        <div class="form-group">
                            <label class="small text-muted">Target Field (Input)</label>
                            <select class="form-control form-control-sm" id="conn-target-field">
                                <option value="prompt">prompt (default)</option>
                                <option value="url">url</option>
                                <option value="query">query</option>
                                <option value="content">content</option>
                            </select>
                            <small class="form-text text-muted">Which input the target node expects</small>
                        </div>

                        <hr>
                        <button class="btn btn-sm btn-outline-danger btn-block" id="delete-connection-btn">
                            <i class="bi bi-trash"></i> Delete Connection
                        </button>
                    </div>
                </div>

                <!-- Monitor Panel -->
                <div class="tab-pane fade h-100 overflow-auto bg-light" id="monitor-panel" role="tabpanel">
                    <!-- Live Execution Section (shown during active run) -->
                    <div id="live-execution-section" class="p-3 d-none">
                        <div class="workflow-progress-container">
                            <div class="workflow-progress-header">
                                <div class="node-name">
                                    <i class="bi bi-arrow-repeat"></i>
                                    <span id="current-node-label">Starting...</span>
                                </div>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="execution-timer" id="execution-timer">00:00</span>
                                    <span class="progress-count" id="progress-count">0/0</span>
                                </div>
                            </div>
                            <div class="workflow-progress-bar">
                                <div class="progress-fill running" id="progress-fill" style="width: 0%"></div>
                            </div>
                        </div>

                        <h6 class="font-weight-bold mb-2"><i class="bi bi-terminal"></i> Live Log</h6>
                        <div id="execution-live-log" class="execution-live-log"></div>
                    </div>

                    <!-- Execution History Section -->
                    <div class="p-3" id="execution-history-section">
                        <h6 class="font-weight-bold mb-3">Workflow Executions</h6>
                        @if($tasks && $tasks->count() > 0)
                            <div class="list-group list-group-flush small">
                                @foreach($tasks as $task)
                                    <div
                                        class="list-group-item list-group-item-action flex-column align-items-start p-3 border rounded shadow-sm mb-2">
                                        <div class="d-flex w-100 justify-content-between mb-1">
                                            <h6 class="mb-1 font-weight-bold text-truncate" style="max-width: 150px;">
                                                #{{ $task->id }}
                                            </h6>
                                            <small class="text-muted">{{ $task->created_at->format('M d, H:i') }}</small>
                                        </div>
                                        <div class="d-flex w-100 justify-content-between align-items-center">
                                            <div>
                                                @if($task->status == 'pending')
                                                    <span class="badge badge-warning">Pending</span>
                                                @elseif($task->status == 'processing')
                                                    <span class="badge badge-info">Processing</span>
                                                @elseif($task->status == 'completed' || $task->status == 'success')
                                                    <span class="badge badge-success">Success</span>
                                                @elseif($task->status == 'failed' || $task->status == 'error')
                                                    <span class="badge badge-danger">Failed</span>
                                                @else
                                                    <span class="badge badge-secondary">{{ ucfirst($task->status) }}</span>
                                                @endif
                                            </div>
                                            <small>{{ $task->created_at->diffForHumans() }}</small>
                                        </div>

                                        <!-- Result Preview (Collapsible) -->
                                        <div class="mt-2 pt-2 border-top">
                                            <button class="btn btn-xs btn-link p-0 text-muted" type="button" data-toggle="collapse"
                                                data-target="#task-result-{{ $task->id }}">
                                                View Logs/Result
                                            </button>
                                            <div class="collapse mt-2" id="task-result-{{ $task->id }}">
                                                <pre class="bg-dark text-white p-2 rounded mb-0"
                                                    style="font-size: 10px; max-height: 200px; overflow-y: auto;">
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        @if(is_array($task->result))
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            {{ json_encode($task->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        @elseif($task->result)
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            {{ $task->result }}
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        @else
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                            (No output yet)
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        @endif
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    </pre>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center text-muted mt-5">
                                <i class="bi bi-check-circle display-4"></i>
                                <p class="mt-3">No workflow executions found.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- AI Assistant Panel (Chat) -->
                <div class="tab-pane fade h-100 bg-white" id="ai-panel" role="tabpanel">
                    <div id="chat-ui-container" class="d-flex flex-column h-100">
                        <!-- Chat Header -->
                        <div class="p-2 border-bottom text-center">
                            <small class="font-weight-bold text-muted">AI Agent Helper</small>
                        </div>
                        <!-- Chat Messages -->
                        <div id="c_history" class="flex-grow-1 overflow-auto p-3">
                            <ul id="chat-list" class="list-unstyled mb-0">
                                <!-- Messages go here -->
                            </ul>
                        </div>
                        <!-- Chat Input -->
                        <div class="p-2 border-top">
                            <div class="input-group">
                                <input type="text" id="user_query" class="form-control form-control-sm"
                                    placeholder="Ask AI...">
                                <div class="input-group-append">
                                    <button class="btn btn-sm btn-primary" id="sndCht"><i class="bi bi-send"></i></button>
                                </div>
                            </div>
                        </div>
                        <!-- Hidden fields for ChatManager -->
                        <input type="hidden" id="conversation_id" value="">
                        <input type="hidden" id="req_id" value="">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        @if(isset($website))
            /* --- Builder Mode --- */
            window.AGENT_WEBSITE_ID = "{{ $website->id }}";
            window.AGENT_INITIAL_STATE = @json($initialState ?? null);
            window.AGENT_SAVE_URL = "{{ $website->id === 'platform' ? route('builder.agent.builder.platform.save') : route('builder.agent.builder.save', $website->id) }}";
            window.AGENT_RUN_URL = "{{ $website->id === 'platform' ? route('builder.agent.builder.platform.run') : route('builder.agent.builder.run', $website->id) }}";
            window.AGENT_STATUS_URL = "{{ $website->id === 'platform' ? url('/builder/agents/builder/platform/execution') : url('/builder/agents/builder/' . $website->id . '/execution') }}/{requestId}/status";
        @else
            /* --- Standalone Mode --- */
            window.AGENT_WEBSITE_ID = null;
            window.AGENT_INITIAL_STATE = @json($initialState ?? null);
            window.AGENT_SAVE_URL = "{{ route('workflows.standalone.update', $workflow->id) }}";
            window.AGENT_RUN_URL = "{{ route('workflows.standalone.run', $workflow->id) }}";
            window.AGENT_STATUS_URL = "{{ route('workflows.standalone.execution.status', [$workflow->id, 'REQUEST_ID']) }}".replace('REQUEST_ID', '{requestId}');
        @endif
    </script>
    <!-- Import Agent Builder JS -->
    @vite(['resources/css/agent-builder.css', 'resources/js/agent-builder.js'])
@endpush