@props(['content', 'badge' => null])
<header data-cms-component="header" data-cms-props="{{ json_encode(['content' => $content, 'badge' => $badge]) }}"
    style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
    <h2 style="margin:0">{!! $content !!}
        @if($badge)
            <span class="aw-badge" style="margin-left:8px;font-size:11px">{{ $badge }}</span>
        @endif
    </h2>
</header>