@extends('layouts.app')

@section('content')
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-transparent p-0 mb-1">
                        <li class="breadcrumb-item"><a
                                href="{{ route('builder.database.index', $website->id) }}">Database</a></li>
                        <li class="breadcrumb-item active">{{ $model->name }}</li>
                    </ol>
                </nav>
                <h1 class="h3">Manage Data</h1>
            </div>
            <div>
                <a href="{{ route('builder.database.edit', ['website' => $website->id, 'model' => $model->id]) }}"
                    class="btn btn-outline-secondary mr-2">
                    Schema
                </a>
                <a href="{{ route('builder.database.entries.create', ['website' => $website->id, 'model' => $model->id]) }}"
                    class="btn btn-primary">
                    <i class="bi bi-plus-lg"></i> Add New Entry
                </a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="thead-light">
                        <tr>
                            @forelse($model->fields ?? [] as $field)
                                <th>{{ $field['label'] }}</th>
                            @empty
                                <th>Data</th>
                            @endforelse
                            <th style="width: 100px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            <tr>
                                @forelse($model->fields ?? [] as $field)
                                    <td>
                                        {{ $entry->data[$field['name']] ?? '-' }}
                                    </td>
                                @empty
                                    <td>
                                        <pre class="small mb-0">{{ json_encode($entry->data) }}</pre>
                                    </td>
                                @endforelse
                                <td>
                                    <a href="{{ route('builder.database.entries.edit', ['website' => $website->id, 'model' => $model->id, 'entry' => $entry->id]) }}"
                                        class="btn btn-sm btn-outline-primary">
                                        Edit
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($entries->isEmpty())
                <div class="p-5 text-center text-muted">
                    <p class="mb-0">No data entries yet.</p>
                </div>
            @endif
        </div>
        {{ $entries->links() }}
    </div>
@endsection