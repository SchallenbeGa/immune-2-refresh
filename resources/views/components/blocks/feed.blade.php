@props(['feedType' => 'global', 'tag' => null])

<div class="feed-container" hx-get="/htmx/home/{{ $feedType }}-feed{{ $tag ? '/' . $tag : '' }}" hx-trigger="load">
    <div class="text-center p-3 text-muted">
        Loading feed...
    </div>
</div>