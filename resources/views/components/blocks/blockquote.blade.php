@props(['content', 'citation' => null])
<blockquote data-cms-component="blockquote"
    data-cms-props="{{ json_encode(['content' => $content, 'citation' => $citation]) }}">
    {!! $content !!}
    @if($citation)
        <br /><em>— {{ $citation }}</em>
    @endif
</blockquote>