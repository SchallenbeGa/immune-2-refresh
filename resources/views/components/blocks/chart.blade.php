@props(['data' => [], 'label' => 'Chart', 'color' => '#ff6b35'])

@php
    $id = 'chart-' . \Illuminate\Support\Str::random(8);
    // Encode data for JS
    $jsonData = json_encode($data);
    $props = json_encode(['data' => $data, 'label' => $label, 'color' => $color]);
@endphp

<svg class="aw-chart js-article-chart" id="{{ $id }}" viewBox="0 0 600 200" role="img" aria-label="{{ $label }}"
    data-json="{{ $jsonData }}" data-color="{{ $color }}" data-cms-component="chart" data-cms-props="{{ $props }}">
</svg>