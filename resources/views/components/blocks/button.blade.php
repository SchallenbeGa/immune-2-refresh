@props([
    'text' => 'Button',
    'url' => '#',
    'style' => 'primary',
    'size' => '',
    'editable' => false,
    'blockId' => null,
    'settings' => []
])
<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="button"
        data-cms-props="{{ json_encode(compact('text', 'url', 'style', 'size')) }}"
    @endif
    class="aw-button-block d-flex {{ ($settings['block_align'] ?? 'start') == 'center' ? 'justify-content-center' : (($settings['block_align'] ?? 'start') == 'right' ? 'justify-content-end' : 'justify-content-start') }}" 
    style="margin: 16px 0;"
>
    <a href="{{ $url }}" class="btn btn-{{ $style }} {{ $size ? 'btn-' . $size : '' }}">{{ $text }}</a>
</div>