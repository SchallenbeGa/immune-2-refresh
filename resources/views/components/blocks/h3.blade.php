@props(['content' => null, 'text' => null])
@php $val = $content ?? $text; @endphp
<h3 data-cms-component="h3" data-cms-props="{{ json_encode(['content' => $val]) }}" {{ $attributes->merge(['class' => '']) }}>{!! $val !!}</h3>