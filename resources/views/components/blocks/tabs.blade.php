@props([
    'tabs' => [],
    'style' => 'tabs', // tabs or pills
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="tabs"
        data-cms-props="{{ json_encode(['tabs' => $tabs, 'style' => $style]) }}"
    @endif
    class="aw-tabs-block" 
    style="margin: 24px 0;"
>
    <ul class="nav nav-{{ $style }}" role="tablist">
        @foreach($tabs as $index => $tab)
            <li class="nav-item">
                <a class="nav-link {{ $index === 0 ? 'active' : '' }}" 
                   data-toggle="tab" 
                   href="#tab-{{ $blockId ?? 'tabs' }}-{{ $index }}"
                   role="tab">
                    {{ $tab['title'] ?? "Tab " . ($index + 1) }}
                </a>
            </li>
        @endforeach
    </ul>
    <div class="tab-content mt-3">
        @foreach($tabs as $index => $tab)
            <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" 
                 id="tab-{{ $blockId ?? 'tabs' }}-{{ $index }}"
                 role="tabpanel">
                {!! $tab['content'] ?? '' !!}
            </div>
        @endforeach
    </div>
</div>
