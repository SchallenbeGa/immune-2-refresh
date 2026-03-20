@props([
    'events' => [],
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="timeline"
        data-cms-props="{{ json_encode(['events' => $events]) }}"
    @endif
    class="aw-timeline-block" 
    style="margin: 24px 0; padding-left: 20px; border-left: 3px solid rgba(255, 107, 53, 0.2);"
>
    @foreach($events as $index => $event)
        <div class="timeline-event" style="position: relative; margin-bottom: 24px; padding-left: 30px;">
            <div class="timeline-marker" style="position: absolute; left: -32px; top: 4px; width: 16px; height: 16px; border-radius: 50%; background: var(--aw-accent, #ff6b35); border: 3px solid #fff;"></div>
            
            @if(isset($event['date']) || isset($event['time']))
                <div class="timeline-date" style="font-size: 13px; color: var(--aw-accent, #ff6b35); font-weight: 600; margin-bottom: 4px;">
                    {{ $event['date'] ?? '' }} {{ $event['time'] ?? '' }}
                </div>
            @endif
            
            @if(isset($event['title']))
                <h4 style="margin: 0 0 8px 0; font-size: 16px; font-weight: 600;">
                    {{ $event['title'] }}
                </h4>
            @endif
            
            @if(isset($event['content']))
                <div class="timeline-content" style="line-height: 1.6; color: rgba(255, 255, 255, 0.8);">
                    {!! $event['content'] !!}
                </div>
            @endif
        </div>
    @endforeach
</div>
