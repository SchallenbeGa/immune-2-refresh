{{-- Builder Component Renderer: Wraps Laravel components with builder controls --}}
@php
    $settings = $block['settings'] ?? [];
    $blockId = $block['id'] ?? 'temp-' . uniqid();
    $blockType = $block['type'];
    $pageId = $pageId ?? request('page_id');
    $editable = $editable ?? true;

    // Map builder block types to component names
    $componentMap = [
        // Media
        'video' => 'blocks.video',
        'audio' => 'blocks.audio',
        // Structure
        'heading' => 'blocks.heading',
        'text' => 'blocks.text',
        'paragraph' => 'blocks.paragraph',
        'button' => 'blocks.button',
        'image' => 'blocks.image',
        'container' => 'blocks.container',
        'card' => 'blocks.card',
        'grid' => 'blocks.grid',
        'grid-2' => 'blocks.grid',
        // Data
        'table' => 'blocks.table',
        // Advanced
        'tabs' => 'blocks.tabs',
        'accordion' => 'blocks.accordion',
        'progress-bar' => 'blocks.progress-bar',
        'pricing-table' => 'blocks.pricing-table',
        'testimonials' => 'blocks.testimonials',
        'faq' => 'blocks.faq',
        'blog-list' => 'blocks.blog-list',
    ];

    $componentName = $componentMap[$blockType] ?? null;

    // Prepare component props from settings
    $componentProps = array_merge($settings, [
        'editable' => $editable,
        'blockId' => $blockId,
        'modelId' => $block['modelId'] ?? null,
        'dynamicData' => $dynamicData ?? null,
    ]);
    $attributes = new \Illuminate\View\ComponentAttributeBag($componentProps);
@endphp

@if($componentName)
    {{-- Render using Laravel component --}}
    @if($editable)
        <div class="builder-block-wrapper position-relative" id="block-{{ $blockId }}" data-block-id="{{ $blockId }}"
            data-label="{{ ucfirst($blockType) }}"
            hx-get="{{ route('builder.block.settings', [$website->id, $blockId], false) }}?page_id={{ $pageId }}"
            hx-target="#builder-settings-panel" hx-trigger="click consume">
    @endif

        <x-dynamic-component :component="$componentName" {{ $attributes }} />

        @if($editable)
                {{-- Builder Controls Overlay --}}
                <div class="block-overlay position-absolute"
                    style="top: -24px; right: 0; background: #007bff; padding: 2px; border-radius: 4px 4px 0 0;">
                    <div class="btn-group btn-group-sm">
                        <span class="btn btn-xs text-white" style="cursor: move; cursor: grab;" title="Drag to Move">
                            <i class="bi bi-arrows-move"></i>
                        </span>
                        <button class="btn btn-xs text-white"
                            hx-get="{{ route('builder.block.settings', [$website->id, $blockId], false) }}?page_id={{ $pageId }}"
                            hx-target="#builder-settings-panel"
                            onclick="event.stopPropagation(); document.querySelectorAll('.selected-block').forEach(el => el.classList.remove('selected-block')); document.getElementById('block-{{ $blockId }}').classList.add('selected-block');"
                            title="Settings">
                            <i class="bi bi-gear-fill"></i>
                        </button>
                        <button class="btn btn-xs text-white" @if(isset($deleteAction)) onclick="{{ $deleteAction }}" @else
                            hx-delete="{{ route('builder.block.delete', [$website->id, $blockId], false) }}?page_id={{ $pageId }}"
                            hx-target="{{ $targetCanvas ?? '#builder-canvas' }}" hx-confirm="Delete this block?"
                        onclick="event.stopPropagation()" @endif title="Delete">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endif
@else
    {{-- Fallback to old block rendering for types not yet converted --}}
    @include('builder.partials.block', ['block' => $block, 'website' => $website, 'pageId' => $pageId, 'editable' => $editable])
@endif