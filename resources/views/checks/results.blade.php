<div class="container">
    <h1>Results for "{{ $check->name }}"</h1>
    <a hx-get="{{ route('check.index') }}" hx-target="#admin-content" hx-indicator="#spinner" class="btn btn-link">← Back to checks</a>

    <table class="table table-sm table-hover mt-3">
        <thead>
            <tr>
                <th>Time</th>
                <th>Status</th>
                <th>Duration (ms)</th>
                <th>Meta</th>
                <th>Message</th>
            </tr>
        </thead>
        <tbody>
            @foreach($results as $r)
            <tr>
                <td>{{ $r->created_at->format('Y-m-d H:i:s') }}</td>
                <td>
                    @if($r->success)
                        <span class="badge bg-success">OK</span>
                    @else
                        <span class="badge bg-danger">FAIL</span>
                    @endif
                </td>
                <td>{{ $r->response_time }}</td>
                <td class="truncate-text" style="display: table-cell;">{{json_encode($r->meta, JSON_PRETTY_PRINT)}}</td>
                <td class="truncate-text" style="display: table-cell;">{{ $r->message }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
