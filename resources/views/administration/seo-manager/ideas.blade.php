@extends('layouts.app_admin')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 bg-light sidebar py-4" style="min-height: 100vh;">
                <h5 class="mb-4 px-3">SEO Manager</h5>
                <div class="list-group list-group-flush">
                    <a href="{{ route('admin.seo-manager.index') }}"
                        class="list-group-item list-group-item-action bg-light">
                        Dashboard
                    </a>
                    <a href="{{ route('admin.seo-manager.keywords') }}"
                        class="list-group-item list-group-item-action bg-light">
                        Keyword Stock
                    </a>
                </div>
            </div>

            <div class="col-md-10 py-4">
                <h1 class="h3 mb-4">Content Strategy Ideas for: <span class="text-primary">{{ $topic }}</span></h1>

                <div class="row">
                    @forelse($ideas as $idea)
                        <div class="col-lg-6 mb-4">
                            <div class="card h-100 shadow-sm">
                                <div class="card-body">
                                    <h5 class="card-title">{{ $idea['title'] ?? 'Untitled Idea' }}</h5>
                                    <div class="mb-2">
                                        <span class="badge badge-info">{{ $idea['intent'] ?? 'General' }}</span>
                                        <span class="badge badge-secondary">{{ $idea['target_persona'] ?? 'Everyone' }}</span>
                                    </div>
                                    <p class="card-text">
                                        <strong>Keyword:</strong> {{ $idea['target_keyword'] ?? 'N/A' }}
                                    </p>
                                    <!-- In a real app, this would pre-fill the article creation wizard -->
                                    <form action="{{ route('admin.article.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="title" value="{{ $idea['title'] ?? '' }}">
                                        <input type="hidden" name="type" value="post">
                                        <input type="hidden" name="slug" value="{{ Str::slug($idea['title'] ?? uniqid()) }}">
                                        <button type="submit" class="btn btn-success btn-sm">Create Draft</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="alert alert-warning">No ideas generated. Try again later.</div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection