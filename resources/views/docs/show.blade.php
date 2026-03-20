@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="row">
            {{-- Docs Sidebar --}}
            <div class="col-md-3 col-lg-2 d-none d-md-block bg-light sidebar py-4"
                style="min-height: 100vh; border-right: 1px solid var(--color-form-border);">
                <h5 class="font-bold px-3 mb-3 text-uppercase text-muted" style="font-size: 0.8rem;">Documentation</h5>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link {{ $article->type === 'docs' && !$article->section_id ? 'active font-weight-bold text-primary' : 'text-dark' }}"
                            href="#">Default</a>
                    </li>
                    {{-- If inside a section, list siblings --}}
                    @if($article->section)
                        <li class="px-3 mt-3 mb-2 text-muted text-uppercase small font-bold">{{ $article->section->title }}</li>
                        @foreach($article->section->articles as $sibling)
                            <li class="nav-item">
                                <a class="nav-link py-1 {{ $sibling->id === $article->id ? 'active font-weight-bold text-primary' : 'text-muted' }}"
                                    href="/{{ $sibling->translation($translation->lang)->slug ?? '#' }}">
                                    {{ $sibling->translation($translation->lang)->title ?? 'Untitled' }}
                                </a>
                            </li>
                        @endforeach
                    @else
                        <li class="nav-item">
                            <a class="nav-link text-muted" href="#">Installation</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link text-muted" href="#">Getting Started</a>
                        </li>
                    @endif
                </ul>
            </div>

            {{-- Main Content --}}
            <div class="col-md-9 col-lg-10 py-5 px-md-5">
                {{-- Inject Metadata --}}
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
                    <div class="d-flex justify-content-end mb-3">
                        <a href="#" onclick="event.preventDefault(); window.ImmuneVisualEditor?.toggle()"
                            class="btn btn-sm btn-outline-primary">
                            ✏️ Edit Page
                        </a>
                    </div>
                @endif

                <h1 class="display-4 font-bold mb-4">{{ $translation->title }}</h1>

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
