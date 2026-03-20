@props([
    'src' => '',
    'url' => '', // alias
    'alt' => '',
    'caption' => '',
    'width' => '100%',
    'editable' => false,
    'blockId' => null,
    'settings' => []
])
@php
    $imageUrl = $url ?: $src;
@endphp

<figure 
    @if($editable) 

           data-block-id="{{ $blockId }}"
            data-cms-component="image"
        data-cms-props="{{ json_encode(compact('src', 'url', 'alt', 'caption')) }}"
    @endif
    class="aw-image-block text-{{ ($settings['block_align'] ?? 'start') == 'center' ? 'center' : (($settings['block_align'] ?? 'start') == 'right' ? 'end' : 'start') }}" 
    style="margin: 24px 0;"
>
    <img src="{{ $imageUrl }}" alt="{{ $alt }}" class="img-fluid d-inline-block" style="max-width: {{ $width }}; border-radius: 8px;">
    @if($caption)
        <figcaption class="text-center text-muted mt-2" style="font-size: 13px; color: #94a3b8;">{{ $caption }}</figcaption>
    @endif
</figure>