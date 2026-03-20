@if(count($blocks) > 0)
    <div class="builder-canvas-content" style="min-height: 100%; padding-bottom: 150px;" id="canvas-container">
        @foreach($blocks as $block)
            @php
                // Check if this block type should use the new component system
                $componentTypes = [
                    // Media
                    'video',
                    'audio',
                    // Structure
                    'heading',
                    'text',
                    'paragraph',
                    'button',
                    'image',
                    'container',
                    'card',
                    'grid',
                    'grid-2',
                    // Data
                    'table',
                    // Advanced
                    'tabs',
                    'accordion',
                    'progress-bar',
                    'pricing-table',
                    'testimonials',
                    'faq'
                ];
                $useComponentRenderer = in_array($block['type'], $componentTypes);
            @endphp

            @if($useComponentRenderer)
                @include('builder.partials.component-renderer', ['block' => $block, 'website' => $website, 'pageId' => $page->id])
            @else
                @include('builder.partials.block', ['block' => $block, 'website' => $website, 'pageId' => $page->id])
            @endif
        @endforeach
    </div>
@else
    <div class="d-flex align-items-center justify-content-center h-100 text-muted" id="canvas-container">
        <div class="text-center">
            <i class="bi bi-box-arrow-in-down display-4 mb-3"></i>
            <p>Drag specific component here to start building</p>
        </div>
    </div>
@endif


{{-- OOB Update for Active Page ID --}}
<input type="hidden" id="active-page-id" value="{{ $page->id }}" hx-swap-oob="true">

<style>
    .builder-block {
        border: 2px solid transparent;
        /* Smoother transition than 1px dashed */
        cursor: default;
        /* Don't show pointer everywhere, only on hover controls */
        position: relative;
    }

    /* Show outline only on hover or selection */
    .builder-block:hover {
        border-color: rgba(0, 123, 255, 0.3);
    }

    .builder-block.selected-block {
        border-color: #007bff !important;
        background-color: rgba(0, 123, 255, 0.02);
        /* Slight tint for selection */
    }

    /* Better floating label */
    .builder-block.selected-block::after {
        content: attr(data-label);
        /* Use dynamic label if available */
        position: absolute;
        top: -24px;
        left: 0;
        /* Align left */
        background: #007bff;
        color: white;
        font-size: 11px;
        font-weight: 500;
        padding: 4px 8px;
        border-radius: 4px 4px 0 0;
        z-index: 100;
        display: block;
    }

    .block-overlay {
        opacity: 0;
        transition: opacity 0.1s;
        pointer-events: none;
        z-index: 90;
    }

    /* Show controls on hover OR selection */
    .builder-block:hover>.block-overlay,
    .builder-block.selected-block>.block-overlay {
        opacity: 1;
        pointer-events: auto;
    }

    /* Highlight valid drop targets when holding an item (Sortable 'sortable-ghost' handles the placeholder, but we want to highlight the container) */
    /* Note: Sortable doesn't add a class to the container on drag start easily without JS events. */
</style>