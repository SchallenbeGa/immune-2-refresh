@props([
    'percentage' => 75,
    'label' => null,
    'showPercentage' => true,
    'color' => 'primary',
    'striped' => false,
    'animated' => false,
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="progress-bar"
        data-cms-props="{{ json_encode(compact('percentage', 'label', 'showPercentage', 'color', 'striped', 'animated')) }}"
    @endif
    class="aw-progress-bar-block" 
    style="margin: 24px 0;"
>
    @if($label)
        <div class="d-flex justify-content-between mb-2">
            <span>{{ $label }}</span>
            @if($showPercentage)
                <span>{{ $percentage }}%</span>
            @endif
        </div>
    @endif
    <div class="progress">
        <div class="progress-bar {{ $striped ? 'progress-bar-striped' : '' }} {{ $animated ? 'progress-bar-animated' : '' }} bg-{{ $color }}" 
             role="progressbar" 
             style="width: {{ $percentage }}%" 
             aria-valuenow="{{ $percentage }}" 
             aria-valuemin="0" 
             aria-valuemax="100"></div>
    </div>
</div>
