@props(['title' => 'Tip', 'content' => ''])

<div class="aw-tip js-article-tip" role="button" tabindex="0" aria-expanded="false" data-cms-component="tip"
    data-cms-props="{{ json_encode(['title' => $title, 'content' => $content]) }}">
    <strong>{{ $title }} — click to expand</strong>
    <div class="aw-tip-body">
        <p>
            {{ $slot }}
        </p>
    </div>
</div>