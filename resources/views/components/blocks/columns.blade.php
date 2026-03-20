@props(['columns' => []])

<div class="row">
    @foreach($columns as $col)
        <div class="{{ $col['width'] ?? 'col' }}">
            <x-block-renderer :blocks="$col['content'] ?? []" />
        </div>
    @endforeach
</div>