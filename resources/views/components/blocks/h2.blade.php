@props(['content' => null, 'text' => null])
@php $val = $content ?? $text; @endphp
<h2 data-cms-component="h2" data-cms-props="{{ json_encode(['content' => $val]) }}" {{ $attributes->merge(['class' => '']) }}>{!! $val !!}</h2>