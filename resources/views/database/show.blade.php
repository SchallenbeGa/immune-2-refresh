@extends('layouts.builder')

@section('content')
    <div class="container-fluid py-4">
        <div class="row mb-4">
            <div class="col-12 d-flex justify-content-between align-items-center">
                <div>
                    <a href="{{ route('sites.database.index', $site) }}"
                        class="text-muted text-decoration-none small mb-2 d-block">
                        <i class="bi bi-arrow-left"></i> Back to Collections
                    </a>
                    <div class="d-flex align-items-center">
                        <span class="display-4 me-3">{{ $model->icon }}</span>
                        <div>
                            <h1 class="h3 font-weight-bold mb-1">{{ $model->name }}</h1>
                            <p class="text-muted mb-0 small">{{ $model->slug }} &bull; {{ $model->records->count() }}
                                Records</p>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary rounded-pill shadow-sm" data-toggle="modal"
                        data-target="#addFieldModal">
                        <i class="bi bi-plus-square me-2"></i> Add Field
                    </button>
                    <button class="btn btn-primary rounded-pill shadow-sm">
                        <i class="bi bi-plus-lg me-2"></i> Add Record
                    </button>
                </div>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 shadow-sm rounded-lg mb-4">
                {{ session('success') }}
            </div>
        @endif

        <div class="row">
            <!-- Schema / Fields Sidebar -->
            <div class="col-md-3">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0 pt-4 pb-2">
                        <h6 class="font-weight-bold text-uppercase small text-muted mb-0">Fields (Schema)</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            @foreach($model->fields as $field)
                                <div
                                    class="list-group-item border-0 px-4 py-3 d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="font-weight-bold text-dark">{{ $field->name }}</div>
                                        <small class="text-muted badge bg-light text-dark border">{{ $field->type }}</small>
                                        @if($field->is_required) <small class="text-danger" title="Required">*</small> @endif
                                    </div>
                                    <div class="dropdown">
                                        <button class="btn btn-sm btn-link text-muted p-0" data-toggle="dropdown">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right border-0 shadow-sm">
                                            <a class="dropdown-item small" href="#">Edit</a>
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item small text-danger" href="#">Delete</a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                            @if($model->fields->isEmpty())
                                <div class="text-center py-4 text-muted small">
                                    No fields defined yet.
                                </div>
                            @endif
                        </div>
                        <div class="p-3 border-top">
                            <button class="btn btn-light btn-block btn-sm rounded-pill text-muted font-weight-bold"
                                data-toggle="modal" data-target="#addFieldModal">
                                + Add Field
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Data Records Table -->
            <div class="col-md-9">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white border-0 pt-4 px-4 d-flex justify-content-between align-items-center">
                        <h6 class="font-weight-bold text-uppercase small text-muted mb-0">Data Records</h6>
                        <div class="input-group input-group-sm" style="width: 200px;">
                            <input type="text" class="form-control bg-light border-0" placeholder="Search...">
                            <div class="input-group-append">
                                <span class="input-group-text bg-light border-0"><i class="bi bi-search"></i></span>
                            </div>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-top-0 px-4 py-3 text-muted small font-weight-bold">ID</th>
                                    @foreach($model->fields as $field)
                                        <th class="border-top-0 px-4 py-3 text-muted small font-weight-bold">{{ $field->name }}
                                        </th>
                                    @endforeach
                                    <th class="border-top-0 px-4 py-3 text-muted small font-weight-bold text-right">Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($records as $record)
                                    <tr>
                                        <td class="px-4 text-muted small">#{{ $record->id }}</td>
                                        @foreach($model->fields as $field)
                                            <td class="px-4">
                                                {{ $record->data[$field->slug] ?? '-' }}
                                            </td>
                                        @endforeach
                                        <td class="px-4 text-right">
                                            <button class="btn btn-sm btn-link text-primary p-0 mr-2"><i
                                                    class="bi bi-pencil"></i></button>
                                            <button class="btn btn-sm btn-link text-danger p-0"><i
                                                    class="bi bi-trash"></i></button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $model->fields->count() + 2 }}" class="text-center py-5">
                                            <div class="text-muted mb-3">
                                                <i class="bi bi-table display-4 opacity-50"></i>
                                            </div>
                                            <h6 class="font-weight-bold text-muted">No records found</h6>
                                            <p class="small text-muted mb-0">Add some data to see it here.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer bg-white border-top-0">
                        {{ $records->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Field Modal -->
    <div class="modal fade" id="addFieldModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title font-weight-bold">Add New Field</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{ route('sites.database.fields.store', [$site, $model]) }}" method="POST">
                    @csrf
                    <div class="modal-body">
                        <div class="form-group mb-3">
                            <label class="font-weight-bold small text-muted text-uppercase">Field Name</label>
                            <input type="text" name="name" class="form-control bg-light border-0"
                                placeholder="e.g. Price, Email, Title" required>
                        </div>
                        <div class="form-group mb-3">
                            <label class="font-weight-bold small text-muted text-uppercase">Data Type</label>
                            <select name="type" class="form-control bg-light border-0 py-2 custom-select">
                                <option value="text">Text (String)</option>
                                <option value="number">Number</option>
                                <option value="boolean">Boolean (Yes/No)</option>
                                <option value="date">Date & Time</option>
                                <option value="email">Email Address</option>
                                <option value="url">URL / Link</option>
                                <option value="image">Image / Media</option>
                                <option value="json">JSON / Object</option>
                            </select>
                        </div>

                        <div class="form-group mb-0">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="is_required" name="is_required"
                                    value="1">
                                <label class="custom-control-label font-weight-bold small" for="is_required">Required
                                    Field</label>
                            </div>
                            <div class="custom-control custom-checkbox">
                                <input type="checkbox" class="custom-control-input" id="is_unique" name="is_unique"
                                    value="1">
                                <label class="custom-control-label font-weight-bold small" for="is_unique">Unique Values
                                    Only</label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-light rounded-pill" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4">Add Field</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection