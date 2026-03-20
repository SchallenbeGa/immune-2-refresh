<div class="container">
    <h1>Checks</h1>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    <div class="row">

        <div class="col-md-12">
            <div class="d-flex gap-1 align-items-center mb-3">
                <div style="flex:1; max-width:900px;">
                    <a hx-get="{{ route('check.create') }}" hx-target="#admin-content"
                        class="btn btn-primary btn-sm">{{text('create_new_btn')}}</a>

                    <a href="{{ route('check.export') }}"
                        class="btn btn-outline-secondary btn-sm ms-2">{{ text('check_export_btn') }}</a>

                    <form hx-post="{{ route('check.import') }}" hx-indicator="#spinner" hx-target="#admin-content" class="d-inline-block ms-2">
                        @csrf
                        <input type="file" name="file" accept=".json" style="display:inline-block">
                        <select name="mode" class="form-select form-select-sm d-inline-block"
                            style="width:auto; vertical-align:middle;">
                            <option value="create">Create new</option>
                            <option value="merge">Merge by name/type</option>
                            <option value="overwrite">Overwrite by id</option>
                        </select>
                        <button class="btn btn-sm btn-outline-success"
                            type="submit">{{ text('check_import_btn') }}</button>
                    </form>

                    <form class="d-inline-block ms-3" hx-target="#admin-content" hx-indicator="#spinner"
                        hx-get="{{ route('check.index') }}">
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name/type/config"
                            class="form-control form-control-sm" style="width:300px; display:inline-block;">
                        <button class="btn btn-sm btn-secondary">{{ text('search_btn') }}</button>
                    </form>
                </div>
            </div>

            <div class="d-flex gap-1">
                <div style="flex:1; max-width:800px;">
                    <div class="shared-partial uptime-90-days-wrapper mb-4">
                        <details>
                            <summary class="text-center">Last 90 Days Uptime</summary>
                            <div id="svg-tooltip" style="
                                position: absolute;
                                background: rgba(0,0,0,0.8);
                                color: white;
                                padding: 6px 10px;
                                border-radius: 4px;
                                font-size: 0.8rem;
                                pointer-events: none;
                                display: none;
                                max-width: 250px;
                                z-index: 1000;
                            "></div>
                            @foreach($items as $check)
                                <div class="mb-3">
                                    <strong>{{ $check->name }} ({{ $check->type }})</strong>

                                    <div class="graphic-container mb-1">
                                        <svg class="availability-time-line-graphic" preserveAspectRatio="none" height="34"
                                            width="450" viewBox="0 0 450 34">
                                            @foreach($check->history as $index => $entry)
                                                @php
                                                    $dailyResults = $entry['results']; // collection of results for the day
                                                    $date = $entry['date'];
                                                    $link = $entry['link'];

                                                    // Determine fill color based on % success
                                                    $successPercent = $entry['success_percent'];
                                                    if (is_null($successPercent)) {
                                                        $color = '#cccccc';
                                                    } else {
                                                        // simple gradient red → green
                                                        $r = round(243 * (100 - $successPercent) / 100 + 61 * $successPercent / 100);
                                                        $g = round(61 * (100 - $successPercent) / 100 + 243 * $successPercent / 100);
                                                        $b = 61;
                                                        $color = "rgb({$r},{$g},{$b})";
                                                    }

                                                    $x = $index * 5;

                                                    // Prepare tooltip with all results
                                                    $tooltipContent = '';
                                                    if ($dailyResults->isEmpty()) {
                                                        $tooltipContent = 'Never run';
                                                    } else {
                                                        foreach ($dailyResults as $r) {
                                                            $status = $r->is_success ? 'OK' : 'FAIL';
                                                            $details = $r->status_code ?? $r->error_message ?? '';
                                                            $tooltipContent .= "<strong>{$r->created_at->format('H:i:s')}</strong> - {$status} - {$details}<br>";
                                                        }
                                                    }
                                                @endphp

                                                <a hx-target="#admin-content" hx-get="{{ $link }}" hx-indicator="#spinner">
                                                    <rect height="34" width="3" x="{{ $x }}" y="0" fill="{{ $color }}"
                                                        class="uptime-day" data-tooltip="{!! $tooltipContent !!}">
                                                    </rect>
                                                </a>
                                            @endforeach

                                        </svg>
                                    </div>

                                    <div class="legend legend-group d-flex align-items-center gap-3">
                                        <div class="legend-item light">
                                            <span class="availability-time-line-legend-day-count">90</span> jours
                                        </div>
                                        <div class="legend-item legend-item-uptime-value">
                                            <span class="uptime-percent">{{ $check->uptime_percent }}</span> % En ligne
                                        </div>
                                        <div class="legend-item light">Aujourd'hui</div>
                                    </div>
                                </div>
                            @endforeach
                        </details>
                    </div>
  {{ $items->withQueryString()->links() }}
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Name</th>
                                <th>Type</th>
                                <th>Config (preview)</th>
                                <th>Freq (min)</th>
                                <th>Active</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($items as $check)
                                <tr>
                                    <td>
                                        @if($check->latestResult)
                                            @if($check->latestResult->success)
                                                <span class="badge bg-success">OK</span>
                                            @else
                                                <span class="badge bg-danger">FAIL</span>
                                            @endif
                                            <small
                                                class="text-muted d-block">{{ $check->latestResult->created_at->diffForHumans() }}</small>
                                        @else
                                            <span class="text-muted">Never run</span>
                                        @endif
                                    </td>
                                    <td style="vertical-align:middle;"><strong>{{ $check->name }}</strong></td>
                                    <td style="vertical-align:middle;">{{ $check->type }}</td>
                                    <td
                                        style="vertical-align:middle; max-width:360px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                        @if(is_array($check->config))
                                            <pre
                                                style="margin:0; max-height:4rem; overflow:auto; font-size:.8rem;">{{ json_encode($check->config, JSON_PRETTY_PRINT) }}</pre>
                                        @elseif($check->config)
                                            <span>{{ \Illuminate\Support\Str::limit($check->config, 200) }}</span>
                                        @else
                                            <em class="text-muted">—</em>
                                        @endif
                                    </td>
                                    <td style="vertical-align:middle;">{{ $check->frequency }}</td>
                                    <td style="vertical-align:middle;">{{ $check->active ? 'Yes' : 'No' }}</td>
                                    <td style="vertical-align:middle;">
                                        <a hx-indicator="#spinner" hx-target="#admin-content"
                                            hx-get="{{ route('check.edit', $check->id) }}"
                                            style="margin:0.2rem;" class="btn btn-sm btn-outline-secondary">{{ text('edit_btn') }}</a>
                                            <form hx-post="{{ route('check.copy', $check->id) }}" hx-indicator="#spinner"
                                            hx-target="#admin-content" style="display:inline-block"
                                           >
                                            @csrf
                                            <button
                                            style="margin:0.2rem;" class="btn btn-sm">{{ text('copy_btn') }}</button>
                                        </form>
                                        <form hx-post="{{ route('check.destroy', $check->id) }}" hx-indicator="#spinner"
                                            hx-target="#admin-content" style="display:inline-block"
                                            onsubmit="return confirm('Delete this check?');">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                class="btn btn-sm btn-outline-danger">{{ text('delete_btn') }}</button>
                                        </form>

                                        <a href="#"
                                        style="margin:0.2rem;" onclick="window.open('{{ route('check.export') }}?ids[]={{ $check->id }}','_blank')"
                                            class="btn btn-sm btn-outline-info">Export</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    {{ $items->withQueryString()->links() }}
                </div>
            </div>
        </div>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const tooltip = document.getElementById('svg-tooltip');

                function showTooltip(rect, e) {
                    tooltip.innerHTML = rect.dataset.tooltip;

                    if (e.type.startsWith('touch')) {
                        tooltip.style.left = (e.touches[0].pageX + 10) + 'px';
                        tooltip.style.top = (e.touches[0].pageY + 10) + 'px';
                    } else {
                        tooltip.style.left = (e.pageX + 10) + 'px';
                        tooltip.style.top = (e.pageY + 10) + 'px';
                    }

                    tooltip.style.display = 'block';
                }

                document.querySelectorAll('.uptime-day').forEach(rect => {
                    // Desktop hover
                    rect.addEventListener('mousemove', e => showTooltip(rect, e));
                    rect.addEventListener('mouseleave', () => tooltip.style.display = 'none');

                    // Mobile tap
                    rect.addEventListener('touchstart', e => {
                        e.preventDefault(); // prevent scrolling
                        showTooltip(rect, e);
                    });
                });

                // Hide tooltip when tapping anywhere else
                document.addEventListener('touchstart', e => {
                    if (!e.target.classList.contains('uptime-day')) {
                        tooltip.style.display = 'none';
                    }
                });
            });
        </script>