@php
    $settings = $block['settings'] ?? [];
    $textAlign = $settings['text_align'] ?? 'left';
    $maxWidth = $settings['max_width'] ?? '100%';
    $blockAlign = $settings['block_align'] ?? 'center';
    $marginStyle = '';

    if ($blockAlign === 'center') {
        $marginStyle = 'margin-left: auto; margin-right: auto;';
    } elseif ($blockAlign === 'left') {
        $marginStyle = 'margin-right: auto;';
    } elseif ($blockAlign === 'right') {
        $marginStyle = 'margin-left: auto;';
    }

    $style = "padding: " . ($settings['padding'] ?? '0') . "; background-color: " . ($settings['background'] ?? 'transparent') . "; color: " . ($settings['text_color'] ?? 'inherit') . "; text-align: $textAlign; max-width: $maxWidth; $marginStyle";
    // Only grid-2 uses the top-level as dropzone for now
    $isTopLevelDropzone = in_array($block['type'], ['grid-2']);
    $blockId = $block['id'] ?? 'temp-' . uniqid();
    $pageId = $pageId ?? request('page_id'); // Ensure integer ID is captured
    $editable = $editable ?? true;
@endphp

<div class="{{ $editable ? 'builder-block' : '' }} position-relative {{ $isTopLevelDropzone && $editable ? 'builder-dropzone' : '' }}"
    id="block-{{ $blockId }}" data-block-id="{{ $blockId }}" data-label="{{ ucfirst($block['type']) }}"
    style="{{ $style }} {{ $block['type'] === 'grid-2' ? 'display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;' : '' }}"
    @if($editable) hx-get="{{ route('builder.block.settings', [$website->id, $blockId]) }}?page_id={{ $pageId }}"
    hx-target="#builder-settings-panel" hx-trigger="click consume" @endif>

    {{-- Render based on type --}}
    @if($block['type'] == 'heading')
        <{{ $settings['tag'] ?? 'h2' }} class="position-relative" contenteditable="true" data-setting-key="text"
            onclick="event.stopPropagation()"
            style="outline: none; min-width: 50px; cursor: text; transition: background 0.2s;"
            onmouseover="this.style.background='rgba(0,123,255,0.05)'"
            onmouseout="this.style.background='transparent'">{!! $settings['text'] !!}</{{ $settings['tag'] ?? 'h2' }}>

    @elseif($block['type'] == 'text')
        <div class="position-relative">
            <p contenteditable="true" data-setting-key="text" onclick="event.stopPropagation()"
                style="outline: none; min-width: 50px; cursor: text; transition: background 0.2s;"
                onmouseover="this.style.background='rgba(0,123,255,0.05)'" onmouseout="this.style.background='transparent'">
                {!! $settings['text'] !!}
            </p>
        </div>

    @elseif($block['type'] == 'button')
        <a href="{{ $settings['url'] ?? '#' }}"
            class="btn btn-{{ $settings['style'] ?? 'primary' }}">{{ $settings['text'] }}</a>

    @elseif($block['type'] == 'image')
        <img src="{{ $settings['url'] }}" alt="{{ $settings['alt'] ?? '' }}" class="img-fluid">

    @elseif($block['type'] == 'container')
        <div class="{{ $settings['width'] ?? 'container' }} builder-dropzone"
            style="min-height: 50px; border: 1px dashed #eee;">
            @if(empty($block['children']))
                <div class="text-muted text-center small py-2">Drop items here</div>
            @else
                @foreach($block['children'] as $child)
                    @include('builder.partials.block', ['block' => $child, 'website' => $website, 'pageId' => $pageId])
                @endforeach
            @endif
        </div>

    @elseif($block['type'] == 'grid-2')
        {{-- Grid children are rendered directly effectively, or we can enforce slots --}}
        {{-- For simplicity, we just render children. In a real grid, we might split them --}}
        @if(empty($block['children']))
            <div class="text-muted text-center small py-2" style="grid-column: span 2;">Drop items here</div>
        @else
            @foreach($block['children'] as $child)
                @include('builder.partials.block', ['block' => $child, 'website' => $website, 'pageId' => $pageId])
            @endforeach
        @endif

    @elseif($block['type'] == 'card')
        <div class="card {{ $settings['shadow'] ?? '' }}" style="border-radius: {{ $settings['border_radius'] }}">
            <div class="card-body builder-dropzone" data-block-id="{{ $block['id'] }}" style="min-height: 50px;">
                @if(empty($block['children']))
                    <div class="text-muted text-center small py-2">Card Content</div>
                @else
                    @foreach($block['children'] as $child)
                        @include('builder.partials.block', ['block' => $child, 'website' => $website, 'pageId' => $pageId])
                    @endforeach
                @endif
            </div>
        </div>

    @elseif($block['type'] == 'form')
        <form>
            @foreach($settings['fields'] ?? [] as $field)
                <div class="form-group">
                    <label>{{ $field['label'] }}</label>
                    <input type="{{ $field['type'] }}" class="form-control" placeholder="{{ $field['placeholder'] }}">
                </div>
            @endforeach
            <button type="button" class="btn btn-primary">{{ $settings['submit_text'] ?? 'Submit' }}</button>
        </form>

    @elseif($block['type'] == 'product-list')
        <div class="row">
            @for($i = 0; $i < ($settings['limit'] ?? 4); $i++)
                <div class="col-md-3 mb-3">
                    <div class="card h-100">
                        <img src="https://via.placeholder.com/300" class="card-img-top">
                        <div class="card-body">
                            <h6>Product Name</h6>
                            <p class="text-muted">$99.00</p>
                        </div>
                    </div>
                </div>
            @endfor
        </div>

    @elseif($block['type'] == 'hero')
        @if(!empty($block['html']))
            {!! $block['html'] !!}
        @else
            @php
                $bgType = $settings['bg_type'] ?? 'image';
                $bgStyle = '';
                if ($bgType === 'gradient') {
                    $bgStyle = 'background: linear-gradient(135deg, var(--primary-color, #667eea) 0%, var(--secondary-color, #764ba2) 100%);';
                } elseif ($bgType === 'color') {
                    $bgColor = $settings['bg_color'] ?? '#000000';
                    $bgStyle = "background-color: $bgColor;";
                } else {
                    $bgImage = $settings['background_image'] ?? 'https://images.unsplash.com/photo-1557683316-973673baf926';
                    $bgStyle = "background-image: url('$bgImage'); background-size: cover; background-position: center;";
                }
            @endphp
            <section class="d-flex align-items-center justify-content-center text-center text-white position-relative"
                style="min-height: {{ $settings['min_height'] ?? '60vh' }}; {{ $bgStyle }} padding: 4rem 1rem;">

                @if($bgType === 'image')
                    <div
                        style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0, {{ $settings['overlay_opacity'] ?? 0.5 }});">
                    </div>
                @endif

                <div class="container position-relative">
                    <h1 class="display-3 font-weight-bold mb-3 animate-fade-in" contenteditable="true" data-setting-key="title"
                        onclick="event.stopPropagation()" style="outline: none;">
                        {!! $settings['title'] ?? 'Hero Title' !!}
                    </h1>
                    <p class="lead mb-5 mx-auto opacity-75" style="max-width: 700px; font-size: 1.25rem;" contenteditable="true"
                        data-setting-key="subtitle" onclick="event.stopPropagation()" style="outline: none;">
                        {!! $settings['subtitle'] ?? 'Subtitle goes here' !!}
                    </p>

                    <div class="hero-actions">
                        @if(isset($settings['buttons']) && is_array($settings['buttons']))
                            @foreach($settings['buttons'] as $button)
                                <a href="{{ $button['url'] ?? '#' }}"
                                    class="btn {{ ($button['style'] ?? 'primary') == 'outline-light' ? 'btn-outline-light' : 'btn-primary' }} btn-lg shadow-lg px-5 py-3 mr-3 mb-3"
                                    style="border-radius: 50px;">{{ $button['text'] ?? 'Button' }}</a>
                            @endforeach
                        @else
                            {{-- Legacy Support --}}
                            @if(!empty($settings['button_text']))
                                <a href="{{ $settings['button_url'] ?? '#' }}"
                                    class="btn btn-primary btn-lg shadow-lg px-5 py-3 mr-3 mb-3"
                                    style="border-radius: 50px;">{{ $settings['button_text'] }}</a>
                            @endif
                            @if(!empty($settings['button_2_text']))
                                <a href="{{ $settings['button_2_url'] ?? '#' }}"
                                    class="btn btn-outline-light btn-lg shadow px-5 py-3 mb-3"
                                    style="border-radius: 50px;">{{ $settings['button_2_text'] }}</a>
                            @endif
                        @endif
                    </div>
                </div>
            </section>
        @endif

    @elseif($block['type'] == 'custom-code')
        <div class="position-relative">
            @if(request()->routeIs('builder.*'))
                <div class="alert alert-info py-1 px-2 mb-0 small">Custom Code Block</div>
            @endif
            {!! $settings['code'] ?? '' !!}
        </div>

    @elseif($block['type'] == 'slider')
        <div id="carousel-{{ $blockId }}" class="carousel slide" data-ride="carousel"
            style="height: {{ $settings['height'] ?? '400px' }}; overflow: hidden;">
            <div class="carousel-inner h-100">
                @foreach($settings['slides'] ?? [] as $index => $slide)
                    <div class="carousel-item h-100 {{ $index === 0 ? 'active' : '' }}">
                        <img src="{{ $slide['image'] }}" class="d-block w-100 h-100" style="object-fit: cover;"
                            alt="{{ $slide['caption'] ?? '' }}">
                        <div class="carousel-caption d-none d-md-block">
                            <h5>{{ $slide['caption'] ?? '' }}</h5>
                        </div>
                    </div>
                @endforeach
            </div>
            <a class="carousel-control-prev" href="#carousel-{{ $blockId }}" role="button" data-slide="prev">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="sr-only">Previous</span>
            </a>
            <a class="carousel-control-next" href="#carousel-{{ $blockId }}" role="button" data-slide="next">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="sr-only">Next</span>
            </a>
        </div>

    @elseif($block['type'] == 'modal')
        <div>
            <!-- Button to Open Modal -->
            <button type="button" class="btn btn-{{ $settings['button_style'] ?? 'primary' }}" data-toggle="modal"
                data-target="#modal-{{ $blockId }}">
                {{ $settings['trigger_text'] ?? 'Open Modal' }}
            </button>

            <!-- Modal Structure -->
            <div class="modal fade" id="modal-{{ $blockId }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">{{ $settings['title'] ?? 'Modal Title' }}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            {!! $settings['body'] ?? 'Modal content...' !!}
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary">Save changes</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>


    @elseif($block['type'] == 'video')
        <div class="position-relative"
            style="padding-bottom: 56.25%; height: 0; overflow: hidden; max-width: {{ $settings['width'] ?? '100%' }}; background: #000;">
            @if($settings['type'] === 'youtube')
                <iframe
                    src="{{ $settings['url'] }}?{{ $settings['autoplay'] ? 'autoplay=1&' : '' }}controls={{ $settings['controls'] ? '1' : '0' }}"
                    style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;" frameborder="0"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen>
                </iframe>
            @elseif($settings['type'] === 'vimeo')
                <iframe src="{{ $settings['url'] }}" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;"
                    frameborder="0" allow="autoplay; fullscreen; picture-in-picture" allowfullscreen>
                </iframe>
            @else
                <video {{ $settings['controls'] ? 'controls' : '' }} {{ $settings['autoplay'] ? 'autoplay' : '' }}
                    style="position: absolute; top: 0; left: 0; width: 100%; height: 100%;">
                    <source src="{{ $settings['url'] }}" type="video/mp4">
                </video>
            @endif
        </div>

    @elseif($block['type'] == 'audio')
        <div class="audio-player p-3 border rounded bg-light">
            @if($settings['title'])
                <h6 class="mb-2">{{ $settings['title'] }}</h6>
            @endif
            <audio {{ $settings['controls'] ? 'controls' : '' }} {{ $settings['autoplay'] ? 'autoplay' : '' }} {{ $settings['loop'] ? 'loop' : '' }} style="width: 100%;">
                <source src="{{ $settings['url'] }}" type="audio/mpeg">
                Your browser does not support the audio element.
            </audio>
        </div>

    @elseif($block['type'] == 'table')
        <table
            class="table {{ $settings['striped'] ? 'table-striped' : '' }} {{ $settings['bordered'] ? 'table-bordered' : '' }} {{ $settings['hover'] ? 'table-hover' : '' }}">
            <thead>
                <tr>
                    @foreach($settings['headers'] ?? [] as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($settings['rows'] ?? [] as $row)
                    <tr>
                        @foreach($row as $cell)
                            <td>{{ $cell }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>

    @elseif($block['type'] == 'tabs')
        <div>
            <ul class="nav nav-{{ $settings['style'] ?? 'tabs' }}" id="tabs-{{ $blockId }}" role="tablist">
                @foreach($settings['tabs'] ?? [] as $index => $tab)
                    <li class="nav-item">
                        <a class="nav-link {{ $index === 0 ? 'active' : '' }}" data-toggle="tab"
                            href="#tab-{{ $blockId }}-{{ $index }}">{{ $tab['title'] }}</a>
                    </li>
                @endforeach
            </ul>
            <div class="tab-content mt-3">
                @foreach($settings['tabs'] ?? [] as $index => $tab)
                    <div class="tab-pane fade {{ $index === 0 ? 'show active' : '' }}" id="tab-{{ $blockId }}-{{ $index }}">
                        {!! $tab['content'] !!}
                    </div>
                @endforeach
            </div>
        </div>

    @elseif($block['type'] == 'accordion')
        <div class="accordion" id="accordion-{{ $blockId }}">
            @foreach($settings['items'] ?? [] as $index => $item)
                <div class="card mb-2">
                    <div class="card-header" id="heading-{{ $blockId }}-{{ $index }}">
                        <h5 class="mb-0">
                            <button class="btn btn-link {{ !($item['open'] ?? false) ? 'collapsed' : '' }}" type="button"
                                data-toggle="collapse" data-target="#collapse-{{ $blockId }}-{{ $index }}">
                                {{ $item['title'] }}
                            </button>
                        </h5>
                    </div>
                    <div id="collapse-{{ $blockId }}-{{ $index }}" class="collapse {{ ($item['open'] ?? false) ? 'show' : '' }}"
                        data-parent="#accordion-{{ $blockId }}">
                        <div class="card-body">
                            {!! $item['content'] !!}
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    @elseif($block['type'] == 'progress-bar')
        <div>
            @if($settings['label'])
                <div class="d-flex justify-content-between mb-2">
                    <span>{{ $settings['label'] }}</span>
                    @if($settings['show_percentage'])
                        <span>{{ $settings['percentage'] }}%</span>
                    @endif
                </div>
            @endif
            <div class="progress">
                <div class="progress-bar {{ $settings['striped'] ? 'progress-bar-striped' : '' }} {{ $settings['animated'] ? 'progress-bar-animated' : '' }} bg-{{ $settings['color'] ?? 'primary' }}"
                    role="progressbar" style="width: {{ $settings['percentage'] ?? 0 }}%"
                    aria-valuenow="{{ $settings['percentage'] ?? 0 }}" aria-valuemin="0" aria-valuemax="100">
                </div>
            </div>
        </div>

    @elseif($block['type'] == 'pricing-table')
        <div class="row">
            @foreach($settings['plans'] ?? [] as $plan)
                <div class="col-md-4 mb-4">
                    <div class="card h-100 {{ $plan['featured'] ? 'border-primary shadow-lg' : 'border' }}">
                        @if($plan['featured'])
                            <div class="card-header bg-primary text-white text-center">
                                <small>MOST POPULAR</small>
                            </div>
                        @endif
                        <div class="card-body text-center">
                            <h4 class="card-title">{{ $plan['name'] }}</h4>
                            <h2 class="my-3">{{ $plan['price'] }}<small class="text-muted">{{ $plan['period'] }}</small></h2>
                            <ul class="list-unstyled my-4">
                                @foreach($plan['features'] as $feature)
                                    <li class="mb-2"><i class="bi bi-check-circle text-success mr-2"></i> {{ $feature }}</li>
                                @endforeach
                            </ul>
                            <a href="{{ $plan['button_url'] }}"
                                class="btn btn-{{ $plan['featured'] ? 'primary' : 'outline-primary' }} btn-block">{{ $plan['button_text'] }}</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    @elseif($block['type'] == 'testimonials')
        @if(($settings['layout'] ?? 'carousel') === 'carousel')
            <div id="testimonials-{{ $blockId }}" class="carousel slide" data-ride="carousel">
                <div class="carousel-inner">
                    @foreach($settings['testimonials'] ?? [] as $index => $testimonial)
                        <div class="carousel-item {{ $index === 0 ? 'active' : '' }} text-center py-5">
                            <img src="{{ $testimonial['image'] }}" class="rounded-circle mb-3" width="80" height="80"
                                alt="{{ $testimonial['author'] }}">
                            <blockquote class="blockquote">
                                <p class="mb-3">"{{ $testimonial['quote'] }}"</p>
                                <footer class="blockquote-footer">{{ $testimonial['author'] }},
                                    <cite>{{ $testimonial['role'] }}</cite>
                                </footer>
                            </blockquote>
                        </div>
                    @endforeach
                </div>
                <a class="carousel-control-prev" href="#testimonials-{{ $blockId }}" role="button" data-slide="prev">
                    <span class="carousel-control-prev-icon bg-dark rounded-circle p-3" aria-hidden="true"></span>
                </a>
                <a class="carousel-control-next" href="#testimonials-{{ $blockId }}" role="button" data-slide="next">
                    <span class="carousel-control-next-icon bg-dark rounded-circle p-3" aria-hidden="true"></span>
                </a>
            </div>
        @else
            <div class="row">
                @foreach($settings['testimonials'] ?? [] as $testimonial)
                    <div class="col-md-6 mb-4">
                        <div class="card h-100">
                            <div class="card-body text-center">
                                <img src="{{ $testimonial['image'] }}" class="rounded-circle mb-3" width="60" height="60"
                                    alt="{{ $testimonial['author'] }}">
                                <p class="card-text">"{{ $testimonial['quote'] }}"</p>
                                <footer class="blockquote-footer mt-3">{{ $testimonial['author'] }}, {{ $testimonial['role'] }}
                                </footer>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    @elseif($block['type'] == 'faq')
        <div>
            @if($settings['title'])
                <h3 class="mb-4">{{ $settings['title'] }}</h3>
            @endif
            <div class="accordion" id="faq-{{ $blockId }}">
                @foreach($settings['questions'] ?? [] as $index => $item)
                    <div class="card mb-2">
                        <div class="card-header" id="faq-heading-{{ $blockId }}-{{ $index }}">
                            <h5 class="mb-0">
                                <button class="btn btn-link {{ $index !== 0 ? 'collapsed' : '' }}" type="button"
                                    data-toggle="collapse" data-target="#faq-collapse-{{ $blockId }}-{{ $index }}">
                                    {{ $item['question'] }}
                                </button>
                            </h5>
                        </div>
                        <div id="faq-collapse-{{ $blockId }}-{{ $index }}" class="collapse {{ $index === 0 ? 'show' : '' }}"
                            data-parent="#faq-{{ $blockId }}">
                            <div class="card-body">
                                {!! $item['answer'] !!}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif($block['type'] == 'cart-view')
        <x-blocks.cart-view />

    @elseif($block['type'] == 'shop-grid' && !empty($block['modelId']))
        <x-blocks.shop-grid :modelId="$block['modelId']" />

    @elseif($block['type'] == 'data-list' && !empty($block['modelId']))
        <x-blocks.data-list :modelId="$block['modelId']" />

    @elseif($block['type'] == 'blog-list' && !empty($block['modelId']))
        <x-blocks.blog-list :modelId="$block['modelId']" :editable="$editable" />

    @elseif(isset($block['html']) || in_array($block['type'], ['html', 'features', 'gallery', 'contact', 'footer', 'blog-list', 'shop-grid']))
        {{-- Rendering raw HTML from SiteGenerator --}}
        {!! $block['html'] ?? '' !!}

    @else
        <div class="alert alert-warning">Unknown block type: {{ $block['type'] }}</div>
    @endif

    {{-- Overlay for interactions --}}
    {{-- Overlay for interactions --}}
    {{-- Overlay for interactions --}}
    @if($editable)
        <div class="block-overlay position-absolute"
            style="top: -24px; right: 0; background: #007bff; padding: 2px; border-radius: 4px 4px 0 0;">
            <div class="btn-group btn-group-sm">
                <span class="btn btn-xs text-white" style="cursor: move; cursor: grab;" title="Drag to Move">
                    <i class="bi bi-arrows-move"></i>
                </span>
                <button class="btn btn-xs text-white"
                    hx-get="{{ route('builder.block.settings', [$website->id, $blockId], false) }}?page_id={{ $pageId }}"
                    hx-target="#builder-settings-panel"
                    onclick="event.stopPropagation(); document.querySelectorAll('.selected-block').forEach(el => el.classList.remove('selected-block')); document.getElementById('block-{{ $blockId }}').classList.add('selected-block');"
                    title="Settings">
                    <i class="bi bi-gear-fill"></i>
                </button>
                <button class="btn btn-xs text-white" @if(isset($deleteAction)) onclick="{{ $deleteAction }}" @else
                    hx-delete="{{ route('builder.block.delete', [$website->id, $blockId], false) }}?page_id={{ $pageId }}"
                    hx-target="{{ $targetCanvas ?? '#builder-canvas' }}" hx-confirm="Delete this block?"
                onclick="event.stopPropagation()" @endif title="Delete">
                    <i class="bi bi-trash-fill"></i>
                </button>
            </div>
        </div>
    @endif
</div>