@props(['content' => null, 'text' => null])
@php $val = $content ?? $text; @endphp
<p data-cms-component="paragraph" data-cms-props="{{ json_encode(['content' => $val]) }}">{!! $val !!}</p>