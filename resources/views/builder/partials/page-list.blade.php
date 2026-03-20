@foreach($website->pages as $p)
    <div class="d-flex align-items-center justify-content-between p-2 mb-1 border rounded {{ (request('page_id') == $p->id || (!request('page_id') && $loop->first)) ? 'bg-primary text-white' : 'bg-white' }}"
        style="cursor: pointer;" hx-get="{{ route('builder.canvas', $website->id) }}?page_id={{ $p->id }}"
        hx-target="#builder-canvas" hx-indicator="#canvas-loader"
        onclick="document.querySelectorAll('#page-list .bg-primary').forEach(el => { el.classList.remove('bg-primary', 'text-white'); el.classList.add('bg-white'); }); this.classList.remove('bg-white'); this.classList.add('bg-primary', 'text-white');">

        <span class="text-truncate" style="max-width: 150px;">
            <i class="bi bi-file-earmark-text mr-2"></i>{{ $p->name }}
        </span>
        @if($p->is_homepage)
            <i class="bi bi-house-door-fill small" title="Homepage"></i>
        @endif
    </div>
@endforeach