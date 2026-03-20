@props([
    'text' => 'Click to edit text',
    'editable' => false,
    'blockId' => null,
    'settings' => []
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="text"
        data-cms-props="{{ json_encode(compact('text')) }}"
        class="position-relative d-flex {{ ($settings['block_align'] ?? 'start') == 'center' ? 'justify-content-center' : (($settings['block_align'] ?? 'start') == 'right' ? 'justify-content-end' : 'justify-content-start') }}"
    @else
        class="aw-text-block d-flex {{ ($settings['block_align'] ?? 'start') == 'center' ? 'justify-content-center' : (($settings['block_align'] ?? 'start') == 'right' ? 'justify-content-end' : 'justify-content-start') }}"
    @endif
    style="margin: 16px 0;"
>
    <p 
        @if($editable)
            contenteditable="true"
            data-setting-key="text"
            onclick="event.stopPropagation()"
            style="outline: none; min-width: 50px;"
        @endif
        class="{{ ($settings['text_align'] ?? 'left') == 'center' ? 'text-center' : (($settings['text_align'] ?? 'left') == 'right' ? 'text-end' : 'text-start') }}"
    >{{ $text }}</p>
</div>
