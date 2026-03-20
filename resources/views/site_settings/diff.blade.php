
<div class="container py-4">
    <h2>Diff: {{ $item->key }}</h2>

    <a hx-target="#admin-content" hx-indicator="#spinner" hx-get="{{ route('site-settings.index') }}" class="btn btn-outline-secondary mb-3">← {{ text('back_btn') }}</a>
  
    @forelse($versions as $version)
        <div class="card mb-4">
            <div class="card-header">
                <strong>Version at {{ $version->created_at->format('F j, Y H:i') }}</strong>
            </div>
            <div class="card-body">
                @php
                    // Simple inline diff using PHP's built-in functions
                    $old = explode("\n", $version->old_value ?? '');
                    $new = explode("\n", $version->new_value ?? '');
                @endphp
                <pre style="background:#f8f9fa;padding:10px;border-radius:5px;overflow:auto;">
@foreach($new as $i => $line)
    @if(!isset($old[$i]))
        <span style="background:#d4edda;">+ {{ $line }}</span>
    @elseif($line !== $old[$i])
        <span style="background:#fff3cd;">- {{ $old[$i] }}</span>
        <span style="background:#d4edda;">+ {{ $line }}</span>
    @else
        {{ $line }}
    @endif
@endforeach
                </pre>
            </div>
        </div>
    @empty
        <p class="text-muted">No previous versions available.</p>
    @endforelse
</div>
