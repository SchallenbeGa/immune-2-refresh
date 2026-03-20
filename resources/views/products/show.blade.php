@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row">
            {{-- Product Header / Info --}}
            <div class="col-md-4 mb-4">
                <div class="sticky-top" style="top: 100px;">
                    <h1 class="font-bold mb-2">{{ $translation->title }}</h1>
                    <div class="d-flex align-items-center mb-3">
                        <span class="h3 mb-0 text-primary font-bold">${{ number_format($article->price ?? 0, 2) }}</span>
                        @if($article->sku)
                            <span class="ml-3 text-muted small">SKU: {{ $article->sku }}</span>
                        @endif
                    </div>

                    <p class="text-muted">{{ $translation->description }}</p>

                    <button class="btn btn-primary btn-lg w-100 mb-3 shadow-sm">
                        Add to Cart
                    </button>

                    @auth
                        @if(auth()->id() === $article->user_id)
                            <a href="#" onclick="event.preventDefault(); window.ImmuneVisualEditor?.toggle()"
                                class="btn btn-sm btn-outline-secondary w-100">
                                ✏️ Edit Product Description
                            </a>
                        @endif
                    @endauth
                </div>
            </div>

            {{-- Product Description (FSE Content) --}}
            <div class="col-md-8">
                {{-- Inject Article Metadata for Editor --}}
                @if(auth()->check() && auth()->id() === $article->user_id)
                    <script>
                        window.ArticleMeta = {
                            id: {{ $article->id }},
                            title: "{{ $translation->title }}",
                            slug: "{{ $translation->slug }}",
                            description: `{{ $translation->description }}`,
                            is_public: {{ $article->is_public ? 'true' : 'false' }}
                            };
                    </script>
                @endif

                <div class="aw-wrapper">
                    @if($translation->content)
                        @php 
                            $blocks = is_string($translation->content) ? json_decode($translation->content, true) : $translation->content; 
                        @endphp
                        @foreach($blocks as $block)
                            <x-block-renderer :block="$block" />
                        @endforeach
                    @else
                        {!! $translation->body !!}
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
