@props(['value' => 0, 'max' => 100, 'label' => 'Risk', 'color' => '#ff6b35'])

@php
    $id = 'gauge-' . \Illuminate\Support\Str::random(8);
    $props = json_encode(['value' => $value, 'max' => $max, 'label' => $label, 'color' => $color]);
@endphp

<div class="aw-gauge js-article-gauge" id="{{ $id }}" data-value="{{ $value }}" data-max="{{ $max }}"
    data-cms-component="gauge" data-cms-props="{{ $props }}">
    <svg viewBox="0 0 200 100" role="img" aria-label="{{ $label }}">
        <defs>
            <linearGradient id="g-{{ $id }}" x1="0" x2="1">
                <stop offset="0%" stop-color="#ffd89b" />
                <stop offset="100%" stop-color="{{ $color }}" />
            </linearGradient>
        </defs>
        <path d="M20 80 A80 80 0 0 1 180 80" fill="none" stroke="rgba(255,255,255,0.05)" stroke-width="12"
            stroke-linecap="round" />
        <path class="js-gauge-arc" d="M20 80 A80 80 0 0 1 180 80" fill="none" stroke="url(#g-{{ $id }})"
            stroke-width="12" stroke-linecap="round" stroke-dasharray="0 500" />
        <circle cx="100" cy="80" r="4" fill="#ffb86b"></circle>
    </svg>

    <div style="font-size:13px">
        <div>{{ $label }}: <strong class="js-gauge-text">0%</strong></div>
        <small>{{ $slot }}</small>
    </div>
</div>