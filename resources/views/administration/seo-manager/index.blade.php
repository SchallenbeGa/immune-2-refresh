<div class="container-fluid">
    <h5 class="mb-4 px-3">SEO Manager</h5>
    <div class="list-group list-group-flush">
        <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('admin.seo-manager.index') }}"
            class="list-group-item list-group-item-action bg-light {{ $nav_active == 'seo-dashboard' ? 'active font-weight-bold' : '' }}">
            Dashboard
        </a>
        <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('admin.seo-manager.keywords') }}"
            class="list-group-item list-group-item-action bg-light {{ $nav_active == 'seo-keywords' ? 'active font-weight-bold' : '' }}">
            Keyword Stock
        </a>

    </div>
    <div class="row">
        <div class="col-md-10 py-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">SEO Performance & Content Equity</h1>
            </div>
            <!-- Actions & Settings -->
            <div id="seo-optimization-card" class="card shadow-sm border-0 mb-4 bg-light">
                <div class="card-body">
                    <h6 class="card-title fw-bold mb-3"><i class="bi bi-sliders"></i> Optimization Settings</h6>

                    @if(isset($is_running) && $is_running)
                        <div class="alert alert-warning mb-0 d-flex justify-content-between align-items-center">
                            <div class="d-flex align-items-center">
                                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                                <div>
                                    <strong>Optimization Running...</strong><br>
                                    <small>Please wait or stop manually.</small>
                                </div>
                            </div>
                            <form action="{{ route('admin.seo-manager.stop-automation') }}" method="POST"
                                  hx-post="{{ route('admin.seo-manager.stop-automation') }}"
                                  hx-target="#seo-optimization-card"
                                  hx-select="#seo-optimization-card"
                                  hx-swap="outerHTML">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger">
                                    <i class="bi bi-stop-circle"></i> Stop
                                </button>
                            </form>
                        </div>
                    @else
                        <form action="{{ route('admin.seo-manager.run-automation') }}" method="POST" id="runForm"
                            hx-post="{{ route('admin.seo-manager.run-automation') }}" hx-target="#seo-optimization-card"
                            hx-select="#seo-optimization-card" hx-swap="outerHTML">
                            @csrf

                            <div class="row g-3 mb-3">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold text-muted">Writing Tone</label>
                                    <select name="tone" class="form-select form-select-sm">
                                        <option value="professional" selected>Professional</option>
                                        <option value="casual">Casual</option>
                                        <option value="journalistic">Journalistic</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-label small fw-bold text-muted">Content Strategy</div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="enable_expansion" value="1"
                                            id="checkExpansion" checked>
                                        <label class="form-check-label small" for="checkExpansion">Auto-Expand
                                            Content</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-label small fw-bold text-muted">Localization</div>
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="enable_translation" value="1"
                                            id="checkTranslation" checked
                                            onchange="document.getElementById('langOptions').style.display = this.checked ? 'flex' : 'none'">
                                        <label class="form-check-label small" for="checkTranslation">Auto-Translate</label>
                                    </div>
                                </div>
                            </div>

                            <div id="langOptions" class="mb-3 flex-wrap gap-2" style="display: flex;">
                                @foreach($targetLanguages as $lang)
                                    <div class="form-check form-check-inline mx-0 me-3">
                                        <input class="form-check-input" type="checkbox" name="target_languages[]" value="{{ $lang->code }}" checked id="lang_{{ $lang->code }}">
                                        <label class="form-check-label small" for="lang_{{ $lang->code }}">{{ $lang->code }} ({{ $lang->label }})</label>
                                    </div>
                                @endforeach
                            </div>

                            <button type="submit" class="btn btn-primary w-100"
                                onclick="this.disabled=true; this.innerText='Starting Optimization...'; htmx.trigger(this.form, 'submit');">
                                <i class="bi bi-lightning-charge-fill"></i> Run Auto-Optimize
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- AI Activity Log -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">logs</h6>
                </div>
                <div class="card-body p-0">
                    <textarea id="aiLogs" class="form-control bg-dark text-monospace text-light border-0"
                        style="height: 300px; font-size: 0.85rem; resize: vertical;" readonly
                        hx-get="{{ route('admin.seo-manager.logs') }}" hx-trigger="every 2s"
                        hx-on::after-swap="this.scrollTop = this.scrollHeight"></textarea>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small">Total Articles</h6>
                            <h2 class="mb-0">{{ $stats['total_articles'] }}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small">Tracked Keywords</h6>
                            <h2 class="mb-0">{{ $stats['tracked_keywords'] }}</h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small">Avg SEO Score</h6>
                            <h2 class="mb-0 text-{{ $stats['avg_seo_score'] > 70 ? 'success' : 'warning' }}">
                                {{ $stats['avg_seo_score'] }}
                            </h2>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-body">
                            <h6 class="text-muted text-uppercase small">Commercial Intent</h6>
                            <h2 class="mb-0 text-primary">{{ $stats['commercial_intent_count'] }}</h2>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Content Opportunities -->
                <div class="col-md-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white border-0">
                            <h5 class="card-title mb-0">High Volume Opportunities</h5>
                        </div>
                        <div class="list-group list-group-flush">
                            @forelse($opportunities as $opp)
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="font-weight-bold">{{ $opp->term }}</span>
                                        <span class="badge badge-light">{{ $opp->volume }} vol</span>
                                        <span class="badge badge-info">{{ $opp->intent }}</span>
                                    </div>
                                    <form action="{{ route('admin.seo-manager.ideas') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="topic" value="{{ $opp->term }}">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Generate Ideas</button>
                                    </form>
                                </div>
                            @empty
                                <div class="list-group-item text-muted">No untargeted high-volume keywords found.</div>
                            @endforelse
                        </div>
                        <div class="card-body">
                            <form action="{{ route('admin.seo-manager.keywords.store') }}" method="POST"
                                class="d-flex gap-2">
                                @csrf
                                <input type="text" name="term" class="form-control" placeholder="Add new keyword..."
                                    required>
                                <select name="intent" class="form-control w-auto">
                                    <option value="informational">Info</option>
                                    <option value="commercial">Commercial</option>
                                    <option value="transactional">Transactional</option>
                                </select>
                                <button type="submit" class="btn btn-primary">Add</button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Recent Articles Audit -->
                <div class="col-md-6">
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-white border-0">
                            <h5 class="card-title mb-0">Article Health Check</h5>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Score</th>
                                        <th>Missing Translations</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($articles as $article)
                                        @php 
                                            $trans = $article->translations->firstWhere('lang', 'en'); 
                                            $existingLangs = $article->translations->pluck('lang')->toArray();
                                            $targets = $targetLanguages->pluck('code')->toArray();
                                            $missing = array_diff($targets, $existingLangs);
                                        @endphp
                                        <tr>
                                            <td class="text-truncate" style="max-width: 200px;">
                                                <div class="fw-bold">{{ $trans->title ?? 'Untitled' }}</div>
                                                <small class="text-muted">{{ $article->created_at->format('M d') }}</small>
                                            </td>
                                            <td>
                                                @if($trans && $trans->seo_score > 0)
                                                    <span class="badge badge-{{ $trans->seo_score > 80 ? 'success' : 'warning' }}">
                                                        {{ $trans->seo_score }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if(empty($missing))
                                                    <span class="badge badge-success text-white"><i class="bi bi-check-all"></i> All Done</span>
                                                @else
                                                    @foreach($missing as $lang)
                                                        <span class="badge badge-light border text-muted" style="font-size: 0.7em;">{{ strtoupper($lang) }}</span>
                                                    @endforeach
                                                @endif
                                            </td>
                                            <td>
                                                <form action="{{ route('admin.seo-manager.audit', $article->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                        Run Audit
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<!-- Enable Bootstrap Modals if not globally loaded -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>