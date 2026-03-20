@props([
    'children' => [],
    'width' => 'container',
    'padding' => '2rem',
    'background' => '#ffffff',
    'editable' => false,
    'blockId' => null,
    'settings' => []
])  
<div @if($editable) 
       data-block-id="{{ $blockId }}"
        data-cms-component="container"
    data-cms-props="{{ json_encode(compact('width', 'padding', 'background')) }}"
        class="builder-dropzone {{ $width }} {{ ($settings['text_align'] ?? 'left') == 'center' ? 'text-center' : (($settings['text_align'] ?? 'left') == 'right' ? 'text-end' : 'text-start') }}"
  @else
    class="aw-container-block {{ $width }} {{ ($settings['text_align'] ?? 'left') == 'center' ? 'text-center' : (($settings['text_align'] ?? 'left') == 'right' ? 'text-end' : 'text-start') }}"
  @endif
    style="padding: {{ $padding }}; background-color: {{ $background }}; min-height: 50px; border: 1px dashed #eee;"
>
    @if($editable && empty($children))
        <div class="text-muted text-center small py-2">Drop items here</div>
    @else
        {{ $slot }}
    @endif
</div>
