<script>
    // Vanilla JS helper for utility workflows
    async function runUtility(workflowId, runUrl, button) {
        // Find config
        const container = button.closest('.card-body');
        const configData = container.querySelector('.workflow-config').dataset.config;
        const config = JSON.parse(configData);
        
        const fileInput = document.getElementById('file-' + workflowId);
        const spinner = button.querySelector('.spinner-border');
        const alertContainer = document.getElementById('alert-' + workflowId);
        const alertMsg = document.getElementById('alert-msg-' + workflowId);
        const progressContainer = document.getElementById('container-' + workflowId);
        const progressBar = document.getElementById('progress-' + workflowId);
        const progressMsg = document.getElementById('msg-' + workflowId);

        // Reset UI
        if (alertContainer) alertContainer.classList.add('d-none');
        if (progressContainer) progressContainer.style.display = 'none';
        if (progressBar) progressBar.style.width = '0%';
        if (progressMsg) progressMsg.textContent = '';

        const formData = new FormData();
        
        // Handle file input
        if (config.has_file_upload) {
            if (fileInput && fileInput.files.length > 0) {
                console.log('File selected');
                formData.append('file', fileInput.files[0]);
                formData.append('source', 'upload');
            } else {
                console.log('No file selected');
                if (config.file_param && !confirm('No file selected. Run with default?')) {
                    return;
                }
                console.log('Running with default');
                formData.append('source', 'server');
            }
        }

        // Set loading state
        button.disabled = true;
        if (spinner) spinner.style.display = 'inline-block';

        try {
            console.log('Fetching', runUrl);
            const response = await fetch(runUrl, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json'
                },
                body: formData
            });
            
            const data = await response.json();
            console.log('Utility Response:', data);

            if (data.jobId) {
                console.log('Job ID found:', data.jobId);
                // Poll for progress
                if (progressContainer) progressContainer.style.display = 'block';
                if (typeof pollProgress === 'function') {
                    pollProgress(data.jobId, 'progress-' + workflowId, 'msg-' + workflowId, 'container-' + workflowId, (final) => {
                        button.disabled = false;
                        if (spinner) spinner.style.display = 'none';
                        
                        if (alertContainer) {
                            alertContainer.classList.remove('d-none', 'alert-success', 'alert-danger');
                            alertContainer.classList.add(final.error ? 'alert-danger' : 'alert-success');
                            if (alertMsg) alertMsg.textContent = final.message;
                            
                            // Hide after 5s
                             setTimeout(() => {
                                alertContainer.classList.add('d-none');
                             }, 5000);
                        }
                    });
                } else {
                    console.error('pollProgress not defined');
                    button.disabled = false;
                    if (spinner) spinner.style.display = 'none';
                }
            } else {
                console.log('Immediate result:', data);
                // Immediate result
                button.disabled = false;
                if (spinner) spinner.style.display = 'none';
                
                if (alertContainer) {
                     alertContainer.classList.remove('d-none', 'alert-success', 'alert-danger');
                     alertContainer.classList.add(data.success ? 'alert-success' : 'alert-danger');
                     if (alertMsg) alertMsg.textContent = data.message;
                     
                     setTimeout(() => {
                        alertContainer.classList.add('d-none');
                     }, 5000);
                }
            }

        } catch (error) {
            console.error('Run Utility Error:', error);
            button.disabled = false;
            if (spinner) spinner.style.display = 'none';
            if (alertContainer) {
                 alertContainer.classList.remove('d-none', 'alert-success');
                 alertContainer.classList.add('alert-danger');
                 if (alertMsg) alertMsg.textContent = 'Error: ' + error.message;
                 alertContainer.classList.remove('d-none');
            }
        }
    }
</script>
<div>
    <div>
        <h1>{{ text('dashboard_title') }}</h1>

        {{-- Admin Utilities --}}
        <div class="card mb-4" x-data="{ message: '', type: '' }">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-tools"></i> Admin Utilities</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    @forelse($utilityWorkflows as $groupName => $workflows)
                        <div class="col-12 mb-2">
                            <h6 class="text-uppercase text-muted small fw-bold">{{ $groupName ?: 'Utilities' }}</h6>
                        </div>
                        @foreach($workflows as $workflow)
                            <div class="col-md-6 mb-4">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="workflow-config d-none" data-config="{{ json_encode($workflow->trigger_config ?? []) }}"></div>
<div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <h6 class="card-title mb-1">
                                                    @if($workflow->icon) <i class="bi {{ $workflow->icon }} me-1"></i> @endif
                                                    {{ $workflow->name }}
                                                </h6>
                                                <p class="card-text small text-muted">{{ $workflow->description }}</p>
                                            </div>
                                            <button class="btn btn-sm btn-link text-muted p-0"
                                                @click="$dispatch('open-workflow-settings', { id: {{ $workflow->id }}, name: '{{ $workflow->name }}', description: '{{ $workflow->description }}', icon: '{{ $workflow->icon }}' })">
                                                <i class="bi bi-gear"></i>
                                            </button>
                                        </div>

                                        <!-- File Input if needed -->
                                        @if(!empty($workflow->trigger_config['has_file_upload']))
                                            <div class="mb-3">
                                                <label class="form-label small">Upload File (Optional)</label>
                                                <input type="file" id="file-{{ $workflow->id }}" class="form-control form-control-sm"
                                                    accept="{{ $workflow->trigger_config['file_extension'] ?? '*' }}">
                                            </div>
                                        @endif

                                        <button class="btn btn-primary btn-sm w-100"
                                            onclick="runUtility('{{ $workflow->id }}', '{{ route('admin.utilities.run', $workflow->id) }}', this)">
                                            <span class="spinner-border spinner-border-sm me-1" style="display:none"></span>
                                            Run Utility
                                        </button>

                                        <!-- Progress Bar -->
                                        @if(!empty($workflow->trigger_config['track_progress']))
                                            <div id="container-{{ $workflow->id }}" style="display:none; margin-top:10px;">
                                                <div class="progress" style="height: 5px;">
                                                    <div id="progress-{{ $workflow->id }}" class="progress-bar" style="width: 0%">
                                                    </div>
                                                </div>
                                                <small id="msg-{{ $workflow->id }}" class="text-muted"
                                                    style="font-size: 10px;"></small>
                                            </div>
                                        @endif

                                        <!-- Message -->
                                        <div id="alert-{{ $workflow->id }}" class="alert mt-2 p-2 mb-0 small d-none"><span id="alert-msg-{{ $workflow->id }}"></span></div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @empty
                        <div class="col-12 text-center text-muted">
                            <p>No utilities configured.</p>
                        </div>
                    @endforelse
                </div>

                <script>
                    // Handle translations form submission
                    function submitTranslations(event) {
                        const form = event.target;
                        const formData = new FormData(form);
                        const source = form.querySelector('input[name="translations_source"]:checked').value;
                        formData.append('source', source);

                        fetch('{{ route('admin.utilities.import-translations') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: formData
                        })
                            .then(res => res.json())
                            .then(data => {
                                Alpine.store('message', data.message);
                                Alpine.store('type', data.success ? 'success' : 'danger');
                                setTimeout(() => {
                                    Alpine.store('message', '');
                                }, 5000);
                            });
                    }

                    // Handle word grids form submission
                    function submitWordGrids(event) {
                        const form = event.target;
                        const formData = new FormData(form);
                        const source = form.querySelector('input[name="grids_source"]:checked').value;
                        formData.append('source', source);

                        fetch('{{ route('admin.utilities.generate-word-grids') }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: formData
                        })
                            .then(res => res.json())
                            .then(data => {
                                Alpine.store('message', data.message);
                                Alpine.store('type', data.success ? 'success' : 'danger');
                                setTimeout(() => {
                                    Alpine.store('message', '');
                                }, 5000);
                            });
                    }
                </script>

                <script>
                    // Import progress tracking functions
                    function pollProgress(jobId, progressBarId, progressMessageId, containerIdId, onComplete) {
                        const interval = setInterval(() => {
                            fetch(`{{ route('admin.import-progress', '') }}/${jobId}`)
                                .then(res => res.json())
                                .then(data => {
                                    const progressBar = document.getElementById(progressBarId);
                                    const progressMessage = document.getElementById(progressMessageId);

                                    if (progressBar) {
                                        progressBar.style.width = data.percent + '%';
                                        progressBar.textContent = data.percent + '%';
                                    }

                                    if (progressMessage) {
                                        progressMessage.textContent = data.message || '';
                                    }

                                    if (data.completed) {
                                        clearInterval(interval);
                                        if (onComplete) onComplete(data);
                                    }
                                })
                                .catch(err => {
                                    console.error('Progress poll error:', err);
                                    clearInterval(interval);
                                });
                        }, 500); // Poll every 500ms
                    }

                    // Alpine helper for workflows


                    function handleArticlesImport(event) {
                        event.preventDefault();

                        if (!confirm('This will seed sample articles. Continue?')) {
                            return false;
                        }

                        const form = event.target;
                        const formData = new FormData(form);
                        const btn = document.getElementById('articlesImportBtn');
                        const container = document.getElementById('articles-progress-container');

                        btn.disabled = true;
                        btn.innerHTML = '<span class=\"spinner-border spinner-border-sm\"></span> Importing...';
                        container.style.display = 'block';

                        fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').content,
                                'Accept': 'application/json'
                            },
                            body: formData
                        })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success && data.jobId) {
                                    pollProgress(data.jobId, 'articles-progress-bar', 'articles-progress-message', 'articles-progress-container', (finalData) => {
                                        btn.disabled = false;
                                        btn.innerHTML = '<i class=\"bi bi-file-earmark-plus\"></i> Import Articles';

                                        Alpine.store('message', finalData.message || data.message);
                                        Alpine.store('type', finalData.error ? 'danger' : 'success');
                                        setTimeout(() => {
                                            container.style.display = 'none';
                                            Alpine.store('message', '');
                                        }, 3000);
                                    });
                                } else {
                                    btn.disabled = false;
                                    btn.innerHTML = '<i class=\"bi bi-file-earmark-plus\"></i> Import Articles';
                                    Alpine.store('message', data.message || 'Import failed');
                                    Alpine.store('type', 'danger');
                                    container.style.display = 'none';
                                }
                            })
                            .catch(err => {
                                btn.disabled = false;
                                btn.innerHTML = '<i class=\"bi bi-file-earmark-plus\"></i> Import Articles';
                                Alpine.store('message', 'Import failed: ' + err.message);
                                Alpine.store('type', 'danger');
                                container.style.display = 'none';
                            });

                        return false;
                    }

                    function handleWordsImport(event) {
                        event.preventDefault();

                        if (!confirm('This will import words and generate levels. This may take a minute. Continue?')) {
                            return false;
                        }

                        const form = event.target;
                        const formData = new FormData(form);
                        const btn = document.getElementById('wordsImportBtn');
                        const container = document.getElementById('words-progress-container');

                        btn.disabled = true;
                        btn.innerHTML = '<span class=\"spinner-border spinner-border-sm\"></span> Importing...';
                        container.style.display = 'block';

                        fetch(form.action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name=\"csrf-token\"]').content,
                                'Accept': 'application/json'
                            },
                            body: formData
                        })
                            .then(res => res.json())
                            .then(data => {
                                if (data.success && data.jobId) {
                                    pollProgress(data.jobId, 'words-progress-bar', 'words-progress-message', 'words-progress-container', (finalData) => {
                                        btn.disabled = false;
                                        btn.innerHTML = '<i class=\"bi bi-journal-code\"></i> Import Words';

                                        Alpine.store('message', finalData.message || data.message);
                                        Alpine.store('type', finalData.error ? 'danger' : 'success');
                                        setTimeout(() => {
                                            container.style.display = 'none';
                                            Alpine.store('message', '');
                                        }, 3000);
                                    });
                                } else {
                                    btn.disabled = false;
                                    btn.innerHTML = '<i class=\"bi bi-journal-code\"></i> Import Words';
                                    Alpine.store('message', data.message || 'Import failed');
                                    Alpine.store('type', 'danger');
                                    container.style.display = 'none';
                                }
                            })
                            .catch(err => {
                                btn.disabled = false;
                                btn.innerHTML = '<i class=\"bi bi-journal-code\"></i> Import Words';
                                Alpine.store('message', 'Import failed: ' + err.message);
                                Alpine.store('type', 'danger');
                                container.style.display = 'none';
                            });

                        return false;
                    }
                </script>

                <!-- Toast Notification -->
                <div x-show="message" x-transition class="alert" :class="'alert-' + type" role="alert"
                    style="margin-top: 1rem;">
                    <span x-text="message"></span>
                </div>

                @if(session('success'))
                    <div class="alert alert-success mt-3" role="alert">
                        {{ session('success') }}
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger mt-3" role="alert">
                        {{ session('error') }}
                    </div>
                @endif
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recent Replay Sessions</span>
                <div class="d-flex gap-3 flex-wrap">
                    <!-- Country Filter -->
                    <form action="{{ route('admin.dashboard') }}" method="GET" class="d-flex align-items-center gap-2">
                        <!-- Preserve other params -->
                        @if(request('sort')) <input type="hidden" name="sort" value="{{ request('sort') }}"> @endif
                        @if(request('direction')) <input type="hidden" name="direction"
                        value="{{ request('direction') }}"> @endif

                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Country</span>
                            <select name="country" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">All</option>
                                @foreach($countries ?? [] as $c)
                                    <option value="{{ $c }}" {{ request('country') == $c ? 'selected' : '' }}>{{ $c }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </form>

                    <!-- Bulk Delete Selected (Hidden by default) -->
                    <form id="bulk-delete-sessions-form" action="{{ route('admin.visits.replay.bulk') }}" method="POST"
                        class="d-inline-flex align-items-center gap-2" style="display:none !important;"
                        onsubmit="return confirm('Are you sure you want to delete the selected sessions?');">
                        @csrf
                        <input type="hidden" name="type" value="selected">
                        <input type="hidden" name="ids" id="bulk-delete-session-ids">
                        <button type="submit" class="btn btn-sm btn-danger">Delete Selected</button>
                    </form>

                    <!-- Delete Oldest N -->
                    <form action="{{ route('admin.visits.replay.bulk') }}" method="POST"
                        class="d-inline-flex align-items-center gap-2"
                        onsubmit="return confirm('Are you sure you want to delete these old sessions?');">
                        @csrf
                        <input type="hidden" name="type" value="oldest">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">Delete oldest</span>
                            <input type="number" name="count" class="form-control" style="width: 70px;" min="1"
                                value="5">
                            <button type="submit" class="btn btn-danger">Go</button>
                        </div>
                    </form>

                    <!-- Task Queue Button -->
                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal"
                        data-bs-target="#taskQueueModal" onclick="loadTaskQueue()">
                        Queue
                    </button>
                </div>
            </div>

            <!-- Task Queue Modal -->
            <div class="modal fade" id="taskQueueModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Agent Task Queue</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="d-flex justify-content-between mb-3">
                                <span id="queueStatus">Loading...</span>
                                <button class="btn btn-sm btn-danger" onclick="clearTaskQueue()">Clear All
                                    Tasks</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped table-sm" id="queueTable">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Prompt</th>
                                            <th>Created</th>
                                        </tr>
                                    </thead>
                                    <tbody></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <script>
                function loadTaskQueue() {
                    const tbody = document.querySelector('#queueTable tbody');
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center">Loading...</td></tr>';

                    fetch('/api/agent/queue/list')
                        .then(res => res.json())
                        .then(data => {
                            tbody.innerHTML = '';
                            if (!data.tasks || data.tasks.length === 0) {
                                tbody.innerHTML = '<tr><td colspan="5" class="text-center">Queue is empty</td></tr>';
                                document.getElementById('queueStatus').innerText = '0 tasks pending';
                                return;
                            }

                            data.tasks.forEach(task => {
                                let promptSummary = '-';
                                if (task.prompt) {
                                    try {
                                        if (typeof task.prompt === 'string') promptSummary = task.prompt.substring(0, 50);
                                        else if (task.prompt.session_id) promptSummary = 'Session: ' + task.prompt.session_id;
                                        else promptSummary = JSON.stringify(task.prompt).substring(0, 50);
                                    } catch (e) { promptSummary = 'Error parsing prompt'; }
                                }

                                const tr = `
                                <tr>
                                    <td>${task.id}</td>
                                    <td><span class="badge bg-secondary">${task.type}</span></td>
                                    <td>
                                        <span class="badge ${task.status === 'processing' ? 'bg-warning' : 'bg-info'}">
                                            ${task.status}
                                        </span>
                                    </td>
                                    <td><small>${promptSummary}</small></td>
                                    <td>${new Date(task.created_at).toLocaleString()}</td>
                                </tr>
                            `;
                                tbody.innerHTML += tr;
                            });
                            document.getElementById('queueStatus').innerText = `${data.tasks.length} tasks pending`;
                        })
                        .catch(err => {
                            console.error(err);
                            tbody.innerHTML = '<tr><td colspan="5" class="text-center text-danger">Failed to load queue</td></tr>';
                        });
                }

                function clearTaskQueue() {
                    if (!confirm('Are you sure you want to delete ALL pending and processing tasks? This cannot be undone.')) return;

                    fetch('/api/agent/queue/clear', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                        }
                    })
                        .then(res => res.json())
                        .then(data => {
                            alert(data.message);
                            loadTaskQueue();
                        })
                        .catch(err => alert('Failed to clear queue'));
                }
            </script>
            <div class="card-body">
                @if(isset($recentRecordings) && $recentRecordings->count() > 0)
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="select-all-sessions"></th>
                                <th>Shop</th>
                                <th>
                                    <a
                                        href="{{ route('admin.index', ['sort' => 'session_id', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc', 'country' => request('country')]) }}">
                                        Session ID @if(request('sort') == 'session_id')
                                        {{ request('direction') == 'asc' ? '↑' : '↓' }} @endif
                                    </a>
                                </th>
                                <th>
                                    <a
                                        href="{{ route('admin.index', ['sort' => 'device_type', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc', 'country' => request('country')]) }}">
                                        Device @if(request('sort') == 'device_type')
                                        {{ request('direction') == 'asc' ? '↑' : '↓' }} @endif
                                    </a>
                                </th>
                                <th>
                                    <a
                                        href="{{ route('admin.index', ['sort' => 'country', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc', 'country' => request('country')]) }}">
                                        Country @if(request('sort') == 'country')
                                        {{ request('direction') == 'asc' ? '↑' : '↓' }} @endif
                                    </a>
                                </th>
                                <th>
                                    <a
                                        href="{{ route('admin.index', ['sort' => 'duration', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc', 'country' => request('country')]) }}">
                                        Duration @if(request('sort') == 'duration')
                                        {{ request('direction') == 'asc' ? '↑' : '↓' }} @endif
                                    </a>
                                </th>
                                <th>
                                    <a
                                        href="{{ route('admin.index', ['sort' => 'last_activity_at', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc', 'country' => request('country')]) }}">
                                        Last Update @if(request('sort') == 'last_activity_at')
                                        {{ request('direction') == 'asc' ? '↑' : '↓' }} @endif
                                    </a>
                                </th>
                                <th>
                                    <a
                                        href="{{ route('admin.index', ['sort' => 'created_at', 'direction' => request('direction') == 'asc' ? 'desc' : 'asc', 'country' => request('country')]) }}">
                                        Date @if(request('sort') == 'created_at' || !request('sort'))
                                        {{ request('direction') == 'asc' ? '↑' : '↓' }} @endif
                                    </a>
                                </th>
                                <th>Download</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentRecordings as $recording)
                                <tr>
                                    <td><input type="checkbox" class="session-checkbox" value="{{ $recording->id }}"></td>
                                    <td>{{ $recording->shop_domain }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($recording->session_id, 8) }}</td>
                                    <td>
                                        @if($recording->device_type == 'mobile')
                                            <span class="badge bg-info">📱 Mobile</span>
                                        @elseif($recording->device_type == 'tablet')
                                            <span class="badge bg-info">📱 Tablet</span>
                                        @elseif($recording->device_type == 'robot')
                                            <span class="badge bg-warning">🤖 Robot</span>
                                        @else
                                            <span class="badge bg-secondary">💻 Desktop</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($recording->country)
                                            <span class="badge bg-secondary">{{ $recording->country }}</span>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($recording->duration)
                                            {{ gmdate("H:i:s", $recording->duration) }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($recording->last_activity_at)
                                            {{ $recording->last_activity_at->format('d/m/Y H:i') }}
                                        @elseif($recording->updated_at)
                                            {{ $recording->updated_at->format('d/m/Y H:i') }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>{{ $recording->created_at->format('d/m/Y H:i') }}</td>
                                    <td>
                                        @if($recording->video_status == 'completed' && $recording->video_path)
                                            <a href="{{ asset('storage/' . $recording->video_path) }}"
                                                class="btn btn-sm btn-success" download target="_blank">Download MP4</a>
                                        @elseif($recording->video_status == 'pending' || $recording->video_status == 'processing')
                                            <button class="btn btn-sm btn-secondary" disabled>
                                                <span class="spinner-border spinner-border-sm" role="status"
                                                    aria-hidden="true"></span>
                                                Generating...
                                            </button>
                                        @elseif($recording->duration > 5)
                                            <a href="{{ route('admin.sessions.video', $recording->session_id) }}"
                                                class="btn btn-sm btn-outline-secondary">Export MP4</a>
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        <a href="{{ route('admin.visits.replay', $recording->session_id) }}"
                                            class="btn btn-sm btn-primary" target="_blank">See</a>

                                        <form action="{{ route('admin.session.destroy', $recording->id) }}" method="POST"
                                            style="display:inline-block;" onsubmit="return confirm('Are you sure?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        </tbody>
                    </table>
                    <div class="mt-3">
                        {{ $recentRecordings->appends(request()->query())->links() }}
                    </div>
                @else
                    <p class="text-muted">No recordings found.</p>
                @endif
            </div>

            <script>
                (function () {
                    const selectAllSessions = document.getElementById('select-all-sessions');
                    const sessionCheckboxes = document.querySelectorAll('.session-checkbox');
                    const bulkDeleteForm = document.getElementById('bulk-delete-sessions-form');
                    const bulkDeleteIds = document.getElementById('bulk-delete-session-ids');

                    function updateBulkActions() {
                        const checked = document.querySelectorAll('.session-checkbox:checked');
                        if (checked.length > 0) {
                            bulkDeleteForm.style.setProperty('display', 'inline-flex', 'important');
                        } else {
                            bulkDeleteForm.style.setProperty('display', 'none', 'important');
                        }

                        const ids = Array.from(checked).map(cb => cb.value);
                        bulkDeleteIds.value = ids.join(',');
                    }

                    if (selectAllSessions) {
                        selectAllSessions.addEventListener('change', function () {
                            sessionCheckboxes.forEach(cb => cb.checked = this.checked);
                            updateBulkActions();
                        });
                    }

                    sessionCheckboxes.forEach(cb => {
                        cb.addEventListener('change', function () {
                            if (!this.checked) {
                                if (selectAllSessions) selectAllSessions.checked = false;
                            } else {
                                if (selectAllSessions && document.querySelectorAll('.session-checkbox:checked').length === sessionCheckboxes.length) {
                                    selectAllSessions.checked = true;
                                }
                            }
                            updateBulkActions();
                        });
                    });
                })();
            </script>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Storage Content (videos/)</span>
                <form id="bulk-delete-storage-form" action="{{ route('admin.storage.delete') }}" method="POST"
                    class="d-inline-flex align-items-center gap-2" style="display:none !important;"
                    onsubmit="return confirm('Are you sure you want to delete the selected files?');">
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="files" id="bulk-delete-storage-files">
                    <button type="submit" class="btn btn-sm btn-danger">Delete Selected</button>
                </form>
            </div>
            <div class="card-body">
                @if(isset($storageFiles) && count($storageFiles) > 0)
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th style="width: 40px;"><input type="checkbox" id="select-all-storage"></th>
                                    <th>Filename</th>
                                    <th>Size</th>
                                    <th>Last Modified</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($storageFiles as $file)
                                    <tr>
                                        <td><input type="checkbox" class="storage-checkbox" value="{{ $file['name'] }}"></td>
                                        <td title="{{ $file['name'] }}">
                                            {{ \Illuminate\Support\Str::limit($file['name'], 50) }}
                                        </td>
                                        <td>
                                            {{ number_format($file['size'] / 1024 / 1024, 2) }} MB
                                        </td>
                                        <td>
                                            {{ date('Y-m-d H:i:s', $file['last_modified']) }}
                                        </td>
                                        <td>
                                            <div class="d-flex gap-2">
                                                <a href="{{ route('admin.storage.download', ['file' => $file['name']]) }}"
                                                    class="btn btn-sm btn-success">
                                                    Download
                                                </a>
                                                <form action="{{ route('admin.storage.delete') }}" method="POST"
                                                    onsubmit="return confirm('Delete {{ $file['name'] }}?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="file" value="{{ $file['name'] }}">
                                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="text-muted">No files found in storage/videos.</p>
                @endif
            </div>

            <script>
                (function () {
                    const selectAllStorage = document.getElementById('select-all-storage');
                    const storageCheckboxes = document.querySelectorAll('.storage-checkbox');
                    const bulkDeleteStorageForm = document.getElementById('bulk-delete-storage-form');
                    const bulkDeleteStorageFiles = document.getElementById('bulk-delete-storage-files');

                    function updateStorageBulkActions() {
                        const checked = document.querySelectorAll('.storage-checkbox:checked');
                        if (checked.length > 0) {
                            bulkDeleteStorageForm.style.setProperty('display', 'inline-flex', 'important');
                        } else {
                            bulkDeleteStorageForm.style.setProperty('display', 'none', 'important');
                        }

                        const files = Array.from(checked).map(cb => cb.value);
                        bulkDeleteStorageFiles.value = files.join(',');
                    }

                    if (selectAllStorage) {
                        selectAllStorage.addEventListener('change', function () {
                            storageCheckboxes.forEach(cb => cb.checked = this.checked);
                            updateStorageBulkActions();
                        });
                    }

                    storageCheckboxes.forEach(cb => {
                        cb.addEventListener('change', function () {
                            if (!this.checked) {
                                if (selectAllStorage) selectAllStorage.checked = false;
                            } else {
                                if (selectAllStorage && document.querySelectorAll('.storage-checkbox:checked').length === storageCheckboxes.length) {
                                    selectAllStorage.checked = true;
                                }
                            }
                            updateStorageBulkActions();
                        });
                    });
                })();
            </script>
        </div>

        <details>
            <summary class="text-center">{{ text('performance_summary') }}</summary>
            <div class="scroll">
                <table class="min-w-full text-left border-collapse">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-2 border-b">{{ text('performance_route') }}</th>
                            <th class="p-2 border-b">{{ text('performance_avg_duration') }}</th>
                            <th class="p-2 border-b">{{ text('performance_max_duration') }}</th>
                            <th class="p-2 border-b">{{ text('performance_avg_memory') }}</th>
                            <th class="p-2 border-b">{{ text('performance_avg_db') }}</th>
                            <th class="p-2 border-b">{{ text('performance_hit') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($routes as $r)
                            <tr class="hover:bg-gray-50">
                                <td class="p-2 border-b">{{ $r->route }}</td>
                                <td class="p-2 border-b">{{ $r->avg_duration }}</td>
                                <td class="p-2 border-b">{{ $r->max_duration }}</td>
                                <td class="p-2 border-b">{{ $r->avg_memory }}</td>
                                <td class="p-2 border-b">{{ $r->avg_db_time }}</td>
                                <td class="p-2 border-b">{{ $r->hits }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </details>
        @if($gitInfo['latestCommit'])
            <div class="alert alert-info">
                <strong>{{text('admin_git_latest_commit')}}:</strong> {{ $gitInfo['latestCommit'] }}
            </div>
        @endif
        @if($gitInfo['githubRepo'])
            <a href="{{ $gitInfo['githubRepo'] }}" target="_blank" class="btn btn-primary mb-3">
                {{text('admin_view_github')}}
            </a>
        @endif
        <div class="card mb-4">
            <div class="card-header">{{text('admin_env')}}</div>
            <div class="card-body">
                <ul>
                    @foreach($status as $key => $value)
                        <li>{{ ucfirst(str_replace('_', ' ', $key)) }}: <strong>{{ $value }}</strong></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">{{text('admin_test_healthcheck')}}</div>
            <div class="card-body">
                <ul>
                    @foreach($tests as $key => $value)
                        <li>{{ ucfirst(str_replace('_', ' ', $key)) }}: <strong>{{ $value }}</strong></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">{{text('admin_error_recent')}}</div>
            <div class="card-body scroll" style="max-height:300px; overflow-y:auto;">
                @forelse($errors as $err)
                    <div style="font-family: monospace; margin-bottom:2px; color:#c0392b;">{{ $err }}</div>
                @empty
                    <p>{{text('admin_error_empty')}}</p>
                @endforelse
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">{{text('admin_git_commit_day')}}</div>
            <div class="card-body">
                <div class="workflow-config d-none" data-config="{{ json_encode($workflow->trigger_config ?? []) }}"></div>
<div class="d-flex align-items-end gap-1" style="height:150px; overflow-x:auto;">
                    @php
                        $maxCommits = max($gitInfo['commitsPerDay'] ?? [1]);
                    @endphp
                    @foreach($gitInfo['commitsPerDay'] ?? [] as $date => $count)
                        <div style="flex:0 0 20px; text-align:center;">
                            <div
                                style="background:#3498db; width:100%; height:{{ ($count / $maxCommits) * 100 }}%; margin-bottom:5px;">
                            </div>
                            <small
                                style="writing-mode: vertical-lr; transform: rotate(180deg); font-size:8px;">{{ \Illuminate\Support\Str::substr($date, 5) }}</small>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">{{text('admin_git_commit_contributor')}}</div>
            <div class="card-body">
                @php
                    $totalCommits = array_sum(array_column($gitInfo['contributors'] ?? [], 'commits')) ?: 1;
                @endphp
                @foreach($gitInfo['contributors'] ?? [] as $contributor)
                    <div class="mb-2">
                        <strong>{{ $contributor['name'] }}</strong>
                        <div style="background:#ddd; height:20px; width:100%; border-radius:4px;">
                            <div
                                style="height:100%; width:{{ ($contributor['commits'] / $totalCommits) * 100 }}%; background:#2ecc71; border-radius:4px;">
                            </div>
                        </div>
                        <small>{{ $contributor['commits'] }} {{text('admin_git_commit')}}
                            ({{ round(($contributor['commits'] / $totalCommits) * 100) }}%)</small>
                    </div>
                @endforeach
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">{{text('admin_git_last_commit')}}</div>
            <div class="card-body scroll" style="max-height:200px; overflow-y:auto;">
                <ul>
                    @foreach($gitInfo['commits'] ?? [] as $commit)
                        <li>{{ $commit }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="card mb-4">
            <div class="card-header">{{text('admin_git_branches')}}</div>
            <div class="card-body scroll" style="max-height:150px; overflow-y:auto;">
                <ul>
                    @foreach($gitInfo['branches'] ?? [] as $branch)
                        <li>{{ trim($branch) }}</li>
                    @endforeach
                </ul>
                @if(isset($recentRecordings) && $recentRecordings->count() > 0)
                    <div class="mt-4">
                        {{ $recentRecordings->appends(request()->query())->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Workflow Settings Modal -->
    <div class="modal fade" id="workflowSettingsModal" tabindex="-1" aria-hidden="true" x-data="{
        show: false,
        workflow: { id: null, name: '', description: '', icon: '' },
        loading: false,
        save() {
            this.loading = true;
            fetch('/console/utilities/utilities/' + this.workflow.id, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    name: this.workflow.name,
                    description: this.workflow.description,
                    icon: this.workflow.icon,
                    trigger_config: {} // We keep original config, need to fetch it first or handle merge in backend. 
                    // For now, let's just update basic info.
                })
            })
            .then(res => res.json())
            .then(data => {
                this.loading = false;
                if(data.success) {
                    location.reload(); 
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(err => {
                this.loading = false;
                alert('Error: ' + err.message);
            });
        }
    }" @open-workflow-settings.window="
        workflow = $event.detail; 
        const modal = new bootstrap.Modal(document.getElementById('workflowSettingsModal'));
        modal.show();
    ">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Settings: <span x-text="workflow.name"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" class="form-control" x-model="workflow.name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" x-model="workflow.description"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Icon (Bootstrap Icons)</label>
                        <input type="text" class="form-control" x-model="workflow.icon">
                        <small class="text-muted">Example: bi-tools</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="runUtility('{{ $workflow->id }}', '{{ route('admin.utilities.run', $workflow->id) }}', this)">
                        <span class="spinner-border spinner-border-sm me-1" style="display:none"></span>
                        Save Changes
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
</div>