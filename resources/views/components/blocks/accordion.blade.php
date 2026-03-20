@props([
    'items' => [],
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="accordion"
        data-cms-props="{{ json_encode(['items' => $items]) }}"
    @endif
    class="aw-accordion-block accordion" 
    id="accordion-{{ $blockId ?? 'accordion' }}"
    style="margin: 24px 0;"
>
    @foreach($items as $index => $item)
        <div class="card mb-2">
            <div class="card-header" id="heading-{{ $blockId ?? 'accordion' }}-{{ $index }}">
                <h5 class="mb-0">
                    <button class="btn btn-link {{ !($item['open'] ?? false) ? 'collapsed' : '' }}" 
                            type="button" 
                            data-toggle="collapse" 
                            data-target="#collapse-{{ $blockId ?? 'accordion' }}-{{ $index }}">
                        {{ $item['title'] ?? "Section " . ($index + 1) }}
                    </button>
                </h5>
            </div>
            <div id="collapse-{{ $blockId ?? 'accordion' }}-{{ $index }}" 
                 class="collapse {{ ($item['open'] ?? false) ? 'show' : '' }}" 
                 data-parent="#accordion-{{ $blockId ?? 'accordion' }}">
                <div class="card-body">
                    {!! $item['content'] ?? '' !!}
                </div>
            </div>
        </div>
    @endforeach
</div>
