@props([
    'children' => [],
    'shadow' => '',
    'borderRadius' => '0.25rem',
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="card"
        data-cms-props="{{ json_encode(compact('shadow', 'borderRadius')) }}"
    @endif
    class="aw-card-block card {{ $shadow }}" 
    style="border-radius: {{ $borderRadius }}; margin: 24px 0;"
>
    <div class="card-body {{ $editable ? 'builder-dropzone' : '' }}" 
         @if($editable) data-block-id="{{ $blockId }}" style="min-height: 50px;" @endif>
        @if($editable && empty($children))
            <div class="text-muted text-center small py-2">Card Content</div>
        @else
            {{ $slot }}
        @endif
    </div>
</div>
