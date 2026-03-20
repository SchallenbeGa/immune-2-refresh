@extends('layouts.editor')

@section('title', 'Preview - ' . $website->name)

@section('topbar')
    @include('builder.partials.navbar', ['active' => 'preview', 'website' => $website])
@endsection

@section('canvas')
    <div class="d-flex flex-column h-100 bg-light">
        <iframe src="{{ route('public.site.home', $website->id) }}" class="flex-grow-1 border-0 w-100 h-100"
            title="Website Preview"></iframe>
    </div>
@endsection

@section('left-sidebar')
    {{-- Hide sidebars for preview --}}
    <style>
        .builder-sidebar-left,
        .builder-sidebar-right {
            display: none !important;
        }

        /* Override Editor Layout for Full Screen Preview */
        .builder-canvas-scroller {
            padding: 0 !important;
            overflow: hidden !important;
            /* Let iframe handle scroll */
        }

        #builder-canvas {
            min-height: 100vh !important;
            height: 100%;
            width: 100% !important;
            box-shadow: none !important;
            background: transparent !important;
        }

        .builder-canvas-wrapper {
            background: #fff !important;
        }
    </style>
@endsection

@section('right-sidebar')
    {{-- Empty section to ensure nothing renders if fallback content exists --}}
@endsection