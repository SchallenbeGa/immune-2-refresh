@props(['content'])
<div class="aw-footnote" data-cms-component="footnote" data-cms-props="{{ json_encode(['content' => $content]) }}">
    {!! $content !!}</div>