@props(['content' => [], 'background' => 'transparent', 'padding' => 'py-5'])

<section class="{{ $padding }}" style="background-color: {{ $background }};">
    <div class="container">
        <x-block-renderer :blocks="$content" />
    </div>
</section>