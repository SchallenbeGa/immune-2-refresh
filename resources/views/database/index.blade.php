@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Data Collections - {{ $site->name }}</h2>
        <button class="btn btn-primary" data-toggle="modal" data-target="#createCollectionModal">
            + New Collection
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($models->isEmpty())
        <div class="card">
            <div class="card-body text-center py-5">
                <div style="font-size: 4rem;">📊</div>
                <h4>No Collections Yet</h4>
                <p class="text-muted">Create your first data collection to store products, blog posts, or custom content</p>
                <button class="btn btn-primary" data-toggle="modal" data-target="#createCollectionModal">
                    Create Collection
                </button>
            </div>
        </div>
    @else
        <div class="row">
            @foreach($models as $model)
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="card-title">
                                        <span style="font-size: 1.5rem;">{{ $model->icon }}</span>
                                        {{ $model->name }}
                                    </h5>
                                    @if($model->description)
                                        <p class="text-muted small">{{ $model->description }}</p>
                                    @endif
                                </div>
                            </div>
                            <div class="mt-3">
                                <span class="badge badge-secondary">{{ $model->fields()->count() }} fields</span>
                                <span class="badge badge-info">{{ $model->records()->count() }} records</span>
                            </div>
                        </div>
                        <div class="card-footer bg-transparent">
                            <a href="{{ route('sites.database.show', [$site, $model]) }}" class="btn btn-sm btn-primary">
                                Manage →
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Create Collection Modal -->
<div class="modal fade" id="createCollectionModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="{{ route('sites.database.store', $site) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">Create New Collection</h5>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Collection Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., Products, Blog Posts, Customers" required>
                        <small class="form-text text-muted">A descriptive name for your data collection</small>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="What will this collection store?"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Icon (emoji)</label>
                        <input type="text" name="icon" class="form-control" placeholder="📦" maxlength="2" value="📊">
                        <small class="form-text text-muted">Single emoji to represent this collection</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Collection</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection