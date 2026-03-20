@if($dataModel)
    <div class="row my-4">
        <div class="col-12 mb-3">
            <h3 class="font-weight-bold">{{ $dataModel->name }}</h3>
            @if($dataModel->description)
                <p class="text-muted">{{ $dataModel->description }}</p>
            @endif
        </div>

        @foreach($records as $record)
            <div class="col-md-4 mb-4">
                <div class="card h-100 border-0 shadow-sm hover-shadow transition">
                    @php
                        // Try to find an image field
                        $imageField = $dataModel->fields->where('type', 'image')->first();
                        $titleField = $dataModel->fields->where('name', 'Name')->first()
                            ?? $dataModel->fields->where('name', 'Title')->first()
                            ?? $dataModel->fields->first();
                    @endphp

                    @if($imageField && !empty($record->data[$imageField->slug]))
                        <img src="{{ $record->data[$imageField->slug] }}" class="card-img-top" alt="Record Image"
                            style="height: 200px; object-fit: cover;">
                    @endif

                    <div class="card-body">
                        @if($titleField)
                            <h5 class="card-title font-weight-bold">{{ $record->data[$titleField->slug] ?? 'Untitled' }}</h5>
                        @endif

                        <div class="card-text text-muted small">
                            @foreach($dataModel->fields as $field)
                                @if($field->id !== ($titleField->id ?? 0) && $field->id !== ($imageField->id ?? 0) && $loop->iteration < 4)
                                    <div class="mb-1">
                                        <strong>{{ $field->name }}:</strong>
                                        {{ Str::limit($record->data[$field->slug] ?? '-', 30) }}
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        @if($records->isEmpty())
            <div class="col-12">
                <div class="alert alert-light text-center">
                    No records found in this collection.
                </div>
            </div>
        @endif
    </div>

    <style>
        .hover-shadow:hover {
            transform: translateY(-5px);
            box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15) !important;
        }

        .transition {
            transition: all 0.3s ease;
        }
    </style>
@else
    <div class="alert alert-danger">
        Data Model not found.
    </div>
@endif