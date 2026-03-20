@props([
    'src' => '',
    'url' => '', // alias
    'title' => '',
    'autoplay' => false,
    'controls' => true,
    'loop' => false,
    'editable' => false,
    'blockId' => null
])

@php
    $audioUrl = $url ?: $src;
@endphp

<div 
@if($editable) 
    data-block-id="{{ $blockId }}"
    data-cms-component="audio"

           data-cms-props="{{ json_encode(compact('src', 'url', 'title', 'autoplay', 'controls', 'loop')) }}"
@endif
    class="aw-audio-block audio-player p-3 border rounded bg-light" 
    style="margin: 24px 0;"
>
    @if($title)
        <h6 class="mb-2">{{ $title }}</h6>
    @endif
    <audio {{ $controls ? 'controls' : '' }} {{ $autoplay ? 'autoplay' : '' }} {{ $loop ? 'loop' : '' }} style="width: 100%;">
        <source src="{{ $audioUrl }}" type="audio/mpeg">
        Your browser does not support the audio element.
    </audio>
</div>