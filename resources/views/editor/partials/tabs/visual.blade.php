<div id="visual_tab" class="tabcontent" style="display:none">
    @php
        $articleTranslation = isset($article) ? $article->translation(App::getLocale()) : null;
        $blocks = ($articleTranslation && $articleTranslation->content) ? json_decode($articleTranslation->content, true) : [];
    @endphp

    <div class="aw-wrapper">
        @if(count($blocks) > 0)
            <x-block-renderer :blocks="$blocks" />
        @else
            {{-- Empty state for new articles or empty content --}}
            <div class="aw-empty-placeholder"
                style="padding: 2rem; text-align: center; color: #6c757d; border: 2px dashed #dee2e6; border-radius: 0.5rem; margin-top: 2rem;">
                <p class="mb-0">{{ text('visual_builder_area') }}</p>
                <small>{{ text('visual_builder_empty_message') }}</small>
            </div>
            <template id="aw-empty-placeholder-template">
                <div class="aw-empty-placeholder"
                    style="padding: 2rem; text-align: center; color: #6c757d; border: 2px dashed #dee2e6; border-radius: 0.5rem; margin-top: 2rem;">
                    <p class="mb-0">{{ text('visual_builder_area') }}</p>
                    <small>{{ text('visual_builder_empty_message') }}</small>
                </div>
            </template>
        @endif
    </div>
    <x-editor.loader />
</div>