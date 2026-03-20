@props([
    'columns' => 2,
    'gap' => '1rem',
    'children' => [],
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="grid"
        data-cms-props="{{ json_encode(compact('columns', 'gap')) }}"
        class="builder-dropzone"
    @endif
    class="aw-grid-block" 
    style="display: grid; grid-template-columns: repeat({{ $columns }}, 1fr); gap: {{ $gap }}; margin: 24px 0;"
>
    @if($editable && empty($children))
        <div class="text-muted text-center small py-2" style="grid-column: span {{ $columns }};">Drop items here</div>
    @else
        {{ $slot }}
    @endif
</div>
