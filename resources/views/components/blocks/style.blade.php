@props(['content' => '', 'scoped' => true])

@php
    $uniqueId = 'style-' . uniqid();
    $isEditorMode = request()->is('editor/*') || request()->is('builder/*') || (isset($editorMode) && $editorMode);
@endphp

{{-- StyleBlock: Injects custom CSS into the article. --}}

<div data-cms-component="style" data-cms-props="{{ json_encode(['content' => $content, 'scoped' => $scoped]) }}"
    contenteditable="false" {{ $attributes->merge(['class' => 'immune-style-block']) }}>

    @if($scoped)
        <style data-style-id="{{ $uniqueId }}">
            /* Scoped Article Styles */
            {!! $content !!}
        </style>
    @else
        <style data-style-id="{{ $uniqueId }}">
            {!! $content !!}
        </style>
    @endif

</div>