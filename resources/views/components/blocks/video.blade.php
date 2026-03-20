@props([
    'src' => '',
    'url' => '', // alias for src
    'type' => 'mp4', // mp4, youtube, vimeo
    'caption' => '',
    'autoplay' => false,
    'controls' => true,
    'width' => '100%',
    'aspectRatio' => '16:9',
    'editable' => false,
    'blockId' => null
])

@php
    $videoUrl = $url ?: $src;
    $isYoutube = $type === 'youtube' || str_contains($videoUrl, 'youtube.com') || str_contains($videoUrl, 'youtu.be');
    $isVimeo = $type === 'vimeo' || str_contains($videoUrl, 'vimeo.com');
@endphp

<figure 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="video"
        data-cms-props="{{ json_encode(compact('src', 'url', 'type', 'caption', 'autoplay', 'controls')) }}"
    @endif
    class="aw-video-block" 
    style="margin: 24px 0;"
>
    <div class="position-relative" style="padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: {{ $width }}; background: #000;">
        @if($isYoutube)
            <iframe 
                src="{{ $videoUrl }}?{{ $autoplay ? 'autoplay=1&' : '' }}controls={{ $controls ? '1' : '0' }}" 
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" 
                frameborder="0" 
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                allowfullscreen>
            </iframe>
        @elseif($isVimeo)
            <iframe 
                src="{{ $videoUrl }}" 
                style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" 
                frameborder="0" 
                allow="autoplay; fullscreen; picture-in-picture" 
                allowfullscreen>
            </iframe>
        @else
            <video {{ $controls ? 'controls' : '' }} {{ $autoplay ? 'autoplay' : '' }} style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;">
                <source src="{{ $videoUrl }}" type="video/mp4">
                Your browser does not support the video tag.
            </video>
        @endif
    </div>
    @if($caption)
        <figcaption style="text-align:center;font-size:13px;color:#94a3b8;margin-top:8px;">{{ $caption }}</figcaption>
    @endif
</figure>