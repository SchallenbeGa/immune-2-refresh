@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="font-bold">Site Snapshots</h2>
                        <p class="text-muted mb-0">Create backups (versions) of your entire website.</p>
                    </div>
                    <form action="{{ route('admin.snapshots.store') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary"
                            style="background-color: var(--color-primary); border-color: var(--color-primary);">
                            <i class="ion-archive"></i> Create Snapshot
                        </button>
                    </form>
                </div>

                @if($snapshots->isEmpty())
                    <div class="alert alert-info">
                        No snapshots found. Create one to backup your site.
                    </div>
                @else
                    <div class="card shadow-sm border-0">
                        <div class="list-group list-group-flush">
                            @foreach($snapshots as $snap)
                                <div class="list-group-item d-flex justify-content-between align-items-center p-3">
                                    <div>
                                        <h5 class="mb-1 font-bold">{{ $snap['name'] }}</h5>
                                        <small class="text-muted">
                                            {{ $snap['size'] }} &bull; {{ $snap['created_at'] }}
                                        </small>
                                    </div>
                                    <div class="btn-group">
                                        <a href="{{ route('admin.snapshots.download', $snap['name']) }}"
                                            class="btn btn-sm btn-outline-dark">
                                            Download
                                        </a>
                                        <form action="{{ route('admin.snapshots.destroy', $snap['name']) }}" method="POST"
                                            onsubmit="return confirm('Delete this snapshot?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection