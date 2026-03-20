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
                <h1 class="h3">Edit Schema</h1>
            </div>
            <a href="{{ route('builder.database.entries', ['website' => $website->id, 'model' => $model->id]) }}"
                class="btn btn-outline-primary">
                View Data
            </a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title mb-4">Fields Definition</h5>

                <form action="{{ route('builder.database.update', ['website' => $website->id, 'model' => $model->id]) }}"
                    method="POST">
                    @csrf
                    @method('PUT')

                    <div id="fields-container">
                        @forelse($model->fields ?? [] as $index => $field)
                            <div class="field-row form-row align-items-center mb-3 p-3 border rounded bg-light">
                                <div class="col">
                                    <label class="small text-muted mb-0">Field Label</label>
                                    <input type="text" name="fields[{{ $index }}][label]" class="form-control"
                                        value="{{ $field['label'] }}" required oninput="updateName(this, {{ $index }})">
                                </div>
                                <div class="col">
                                    <label class="small text-muted mb-0">System Name (Slug)</label>
                                    <input type="text" name="fields[{{ $index }}][name]" id="slug-{{ $index }}"
                                        class="form-control bg-white" value="{{ $field['name'] }}" readonly>
                                </div>
                                <div class="col">
                                    <label class="small text-muted mb-0">Type</label>
                                    <select name="fields[{{ $index }}][type]" class="form-control">
                                        <option value="text" {{ $field['type'] == 'text' ? 'selected' : '' }}>Text</option>
                                        <option value="textarea" {{ $field['type'] == 'textarea' ? 'selected' : '' }}>Long Text
                                        </option>
                                        <option value="image" {{ $field['type'] == 'image' ? 'selected' : '' }}>Image</option>
                                        <option value="number" {{ $field['type'] == 'number' ? 'selected' : '' }}>Number</option>
                                        <option value="date" {{ $field['type'] == 'date' ? 'selected' : '' }}>Date</option>
                                    </select>
                                </div>
                                <div class="col">
                                    <label class="small text-muted mb-0">Validation</label>
                                    <div class="d-flex align-items-center">
                                        <div class="custom-control custom-checkbox mr-2">
                                            <input type="checkbox" class="custom-control-input" id="req-{{ $index }}"
                                                name="fields[{{ $index }}][required]" value="1" {{ isset($field['required']) && $field['required'] ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="req-{{ $index }}">Req</label>
                                        </div>
                                        <input type="text" name="fields[{{ $index }}][rules]"
                                            class="form-control form-control-sm" placeholder="e.g. min:3|max:20"
                                            value="{{ $field['rules'] ?? '' }}">
                                    </div>
                                </div>
                                <div class="col-auto pt-4">
                                    <button type="button" class="btn btn-sm btn-outline-danger"
                                        onclick="this.closest('.field-row').remove()">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="text-center text-muted py-3" id="no-fields-msg">
                                No fields defined yet. Add your first field!
                            </div>
                        @endforelse
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-outline-secondary" onclick="addField()">
                            <i class="bi bi-plus-circle"></i> Add Field
                        </button>
                    </div>

                    <hr class="my-4">
                    <button type="submit" class="btn btn-primary">Save Schema</button>
                </form>
            </div>
        </div>
    </div>

    <script>
        let fieldCount = {{ count($model->fields ?? []) }};

        function addField() {
            document.getElementById('no-fields-msg')?.remove();

            const container = document.getElementById('fields-container');
            const div = document.createElement('div');
            div.className = 'field-row form-row align-items-center mb-3 p-3 border rounded bg-light';
            div.innerHTML = `
                        <div class="col">
                            <label class="small text-muted mb-0">Field Label</label>
                            <input type="text" name="fields[${fieldCount}][label]" class="form-control" placeholder="e.g. Title" required oninput="updateName(this, ${fieldCount})">
                        </div>
                        <div class="col">
                            <label class="small text-muted mb-0">System Name</label>
                            <input type="text" name="fields[${fieldCount}][name]" id="slug-${fieldCount}" class="form-control bg-white" readonly>
                        </div>
                        <div class="col">
                            <label class="small text-muted mb-0">Type</label>
                            <select name="fields[${fieldCount}][type]" class="form-control">
                                <option value="text">Text</option>
                                <option value="textarea">Long Text</option>
                                <option value="image">Image</option>
                                <option value="number">Number</option>
                                <option value="date">Date</option>
                            </select>
                        </div>
                        <div class="col">
                            <label class="small text-muted mb-0">Validation</label>
                            <div class="d-flex align-items-center">
                                <div class="custom-control custom-checkbox mr-2">
                                    <input type="checkbox" class="custom-control-input" id="req-${fieldCount}" name="fields[${fieldCount}][required]" value="1">
                                    <label class="custom-control-label" for="req-${fieldCount}">Req</label>
                                </div>
                                <input type="text" name="fields[${fieldCount}][rules]" class="form-control form-control-sm" placeholder="e.g. min:3|max:20">
                            </div>
                        </div>
                        <div class="col-auto pt-4">
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="this.closest('.field-row').remove()">
                                <i class="bi bi-trash"></i>
                            </button>
                        </div>
                    `;
            container.appendChild(div);
            fieldCount++;
        }

        function updateName(input, index) {
            const slug = input.value.toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '');
            document.getElementById('slug-' + index).value = slug;
        }
    </script>
@endsection