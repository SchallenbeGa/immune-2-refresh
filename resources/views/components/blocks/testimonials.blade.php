@props([
    'testimonials' => [],
    'layout' => 'carousel', // carousel or grid
    'editable' => false,
    'blockId' => null
])

<div 
    @if($editable) 
        data-block-id="{{ $blockId }}"
        data-cms-component="testimonials"
        data-cms-props="{{ json_encode(['testimonials' => $testimonials, 'layout' => $layout]) }}"
    @endif
    class="aw-testimonials-block" 
    style="margin: 24px 0;"
>
    @if($layout === 'carousel')
        <div id="testimonials-{{ $blockId ?? 'testimonials' }}" class="carousel slide" data-ride="carousel">
            <div class="carousel-inner">
                @foreach($testimonials as $index => $testimonial)
                    <div class="carousel-item {{ $index === 0 ? 'active' : '' }} text-center py-5">
                        <img src="{{ $testimonial['image'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($testimonial['author'] ?? 'User') }}" 
                             class="rounded-circle mb-3" 
                             width="80" 
                             height="80" 
                             alt="{{ $testimonial['author'] ?? 'User' }}">
                        <blockquote class="blockquote">
                            <p class="mb-3">"{{ $testimonial['quote'] ?? '' }}"</p>
                            <footer class="blockquote-footer">
                                {{ $testimonial['author'] ?? 'Anonymous' }}, 
                                <cite>{{ $testimonial['role'] ?? '' }}</cite>
                            </footer>
                        </blockquote>
                    </div>
                @endforeach
            </div>
            <a class="carousel-control-prev" href="#testimonials-{{ $blockId ?? 'testimonials' }}" role="button" data-slide="prev">
                <span class="carousel-control-prev-icon bg-dark rounded-circle p-3"></span>
            </a>
            <a class="carousel-control-next" href="#testimonials-{{ $blockId ?? 'testimonials' }}" role="button" data-slide="next">
                <span class="carousel-control-next-icon bg-dark rounded-circle p-3"></span>
            </a>
        </div>
    @else
        <div class="row">
            @foreach($testimonials as $testimonial)
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <img src="{{ $testimonial['image'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($testimonial['author'] ?? 'User') }}" 
                                 class="rounded-circle mb-3" 
                                 width="60" 
                                 height="60" 
                                 alt="{{ $testimonial['author'] ?? 'User' }}">
                            <p class="card-text">"{{ $testimonial['quote'] ?? '' }}"</p>
                            <footer class="blockquote-footer mt-3">
                                {{ $testimonial['author'] ?? 'Anonymous' }}, {{ $testimonial['role'] ?? '' }}
                            </footer>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
