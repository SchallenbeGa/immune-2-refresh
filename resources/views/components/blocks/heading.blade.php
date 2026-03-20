@props([
    'text' => 'Heading',
    'tag' => 'h2',
    'editable' => false,
    'blockId' => null,
    'settings' => []
])
<{{ $tag }} 
  @if($editable) 
    data-block-id="{{ $blockId }}"
    data-cms-component="heading"
    data-cms-props="{{ json_encode(compact('text', 'tag')) }}"

           contenteditable="true"
    data-setting-key="text"

           onclick="event.stopPropagation()"
        style="outline: none; min-width: 50px;"
            class="position-relative {{ ($settings['text_align'] ?? 'left') == 'center' ? 'text-center' : (($settings['text_align'] ?? 'left') == 'right' ? 'text-end' : 'text-start') }}"
@else
        class="aw-heading-block {{ ($settings['text_align'] ?? 'left') == 'center' ? 'text-center' : (($settings['text_align'] ?? 'left') == 'right' ? 'text-end' : 'text-start') }}"
    @endif
    style="margin: 16px 0;"
>{{ $text }}</{{ $tag }}>
