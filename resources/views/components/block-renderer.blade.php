@props(['blocks' => []])

@foreach ($blocks as $block)
    <x-dynamic-component :component="'blocks.' . ($block['type'] instanceof \App\Enums\BlockType ? $block['type']->value : $block['type'])" :attributes="new \Illuminate\View\ComponentAttributeBag($block)" />
@endforeach