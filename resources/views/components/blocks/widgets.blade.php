@props(['widgets'])
<div class="aw-widgets" aria-hidden="false">
    @foreach($widgets as $widget)
        <div class="aw-card" role="region" aria-label="{{ $widget['title'] ?? 'Widget' }}">
            @if(isset($widget['title']))
                <strong>{{ $widget['title'] }}</strong>
            @endif
            @if(isset($widget['description']))
                <p style="margin:6px 0 0;">{!! $widget['description'] !!}</p>
            @endif

            @if($widget['type'] === 'gauge')
                <x-blocks.gauge 
                    :value="$widget['value']" 
                    :max="$widget['max'] ?? 100" 
                    :label="$widget['label'] ?? 'Gauge'" 
                    :color="$widget['color'] ?? '#ff6b35'">
                    {{ $widget['slot'] ?? '' }}
                </x-blocks.gauge>
            @elseif($widget['type'] === 'chart')
                <x-blocks.chart 
                    :data="$widget['data']" 
                    :label="$widget['label'] ?? 'Chart'" 
                    :color="$widget['color'] ?? '#ff6b35'" 
                />
            @endif

            @if(isset($widget['footer']))
                <div style="font-size:12px;margin-top:6px;">{{ $widget['footer'] }}</div>
            @endif
        </div>
    @endforeach
</div>
