@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <h2 class="font-bold mb-4">Media Library</h2>

                <div class="card shadow-sm border-0 p-4">
                    @if($files->isEmpty())
                        <div class="text-center py-5">
                            <p class="text-muted">No files uploaded yet.</p>
                            <small>Upload images via the Visual Editor to see them here.</small>
                        </div>
                    @else
                        <div class="row">
                            @foreach($files as $file)
                                <div class="col-md-3 mb-4">
                                    <div class="card h-100 shadow-sm">
                                        <div style="height: 150px; overflow: hidden; background: #f8f9fa;"
                                            class="d-flex align-items-center justify-content-center">
                                            @if(Str::startsWith($file['mime'], 'image'))
                                                <img src="{{ $file['path'] }}" class="img-fluid"
                                                    style="object-fit: cover; width: 100%; height: 100%;">
                                            @else
                                                <span class="font-bold text-muted">FILE</span>
                                            @endif
                                        </div>
                                        <div class="card-body p-2">
                                            <p class="small text-truncate mb-1" title="{{ $file['name'] }}">{{ $file['name'] }}</p>
                                            <p class="small text-muted mb-2">{{ $file['size'] }}</p>
                                            <button
                                                onclick="navigator.clipboard.writeText('{{ $file['path'] }}'); alert('Copied URL!');"
                                                class="btn btn-sm btn-outline-primary w-100"
                                                style="color: var(--color-primary); border-color: var(--color-primary);">
                                                Copy URL
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection