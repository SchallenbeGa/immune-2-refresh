@extends('layouts.app')

@section('content')
    <div class="post-page" data-article-id="{{ $article->id }}">
        @if(auth()->check() && (auth()->user()->is_admin || auth()->id() === $article->user_id))
            <script>
                window.ArticleMeta = {
                    id: {{ $article->id }},
                    title: @json($translation->title),
                    slug: @json($translation->slug),
                    description: @json($translation->description),
                    is_public: {{ $article->is_public ? 'true' : 'false' }}
                                    };
            </script>
        @endif

        {{-- Render the FSE Content --}}
        {!! $translation->body !!}
    </div>
@endsection