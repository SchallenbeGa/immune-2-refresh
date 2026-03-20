@extends('layouts.app')

@section('content')
    <div class="row h-100">
        <!-- Sidebar / Nav for Builder parts -->
        <div class="col-md-3 bg-white border-right h-100 p-0">
            <div class="p-3 border-bottom">
                <h5 class="mb-0">{{ $website->name }}</h5>
                <small class="text-muted">Database Manager</small>
            </div>
            <div class="list-group list-group-flush">
                <a href="{{ route('builder.edit', $website->id) }}" class="list-group-item list-group-item-action">
                    <i class="bi bi-window-sidebar mr-2"></i> Page Builder
                </a>
                <a href="{{ route('builder.database.index', $website->id) }}"
                    class="list-group-item list-group-item-action active">
                    <i class="bi bi-database mr-2"></i> Database
                </a>
            </div>
        </div>

        <!-- Main Content -->
        <div class="col-md-9 p-4 bg-light h-100 overflow-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h3 mb-0">Collections</h1>
                <button class="btn btn-primary" onclick="document.getElementById('new-model-form').style.display='block'">
                    <i class="bi bi-plus-lg mr-1"></i> New Collection
                </button>
            </div>

            <div id="new-model-form" class="card mb-4 shadow-sm" style="display: none;">
                <div class="card-body">
                    <form action="{{ route('builder.database.store', $website->id) }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Collection Name</label>
                            <input type="text" name="name" class="form-control"
                                placeholder="e.g. Products, Team Members, Blog Posts" required>
                        </div>
                        <div class="text-right">
                            <button type="button" class="btn btn-link text-muted"
                                onclick="document.getElementById('new-model-form').style.display='none'">Cancel</button>
                            <button type="submit" class="btn btn-primary">Create Collection</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="row">
                @forelse($models as $model)
                    <div class="col-md-4 mb-4">
                        <div class="card shadow-sm h-100">
                            <div class="card-body">
                                <h5 class="card-title">{{ $model->name }}</h5>
                                <p class="card-text text-muted small">
                                    {{ count($model->fields ?? []) }} fields defined.
                                </p>
                            </div>
                            <div class="card-footer bg-white border-top-0 d-flex justify-content-between">
                                <a href="{{ route('builder.database.entries', ['website' => $website->id, 'model' => $model->id]) }}"
                                    class="btn btn-sm btn-outline-primary">
                                    Manage Data
                                </a>
                                <a href="{{ route('builder.database.edit', ['website' => $website->id, 'model' => $model->id]) }}"
                                    class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-gear"></i> Schema
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">
                        <i class="bi bi-database display-4 mb-3 d-block opacity-50"></i>
                        <p>No collections found. Create your first data collection!</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
@endsection