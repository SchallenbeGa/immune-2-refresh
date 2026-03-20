@props(['content' => null, 'text' => null])
@php $val = $content ?? $text; @endphp
<h1 data-cms-component="h1" data-cms-props="{{ json_encode(['content' => $val]) }}" {{ $attributes->merge(['class' => '']) }}>{!! $val !!}</h1>