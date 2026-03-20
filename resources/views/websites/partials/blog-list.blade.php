@if($dataModel)
    <div class="blog-list my-5">
        <div class="row">
            <div class="col-12 mb-5 text-center">
                <h2 class="font-weight-bold display-5">{{ $dataModel->name }}</h2>
                @if($dataModel->description)
                    <p class="lead text-muted">{{ $dataModel->description }}</p>
                @endif
                <hr class="w-25 mx-auto">
            </div>

            @foreach($records as $record)
                @php
                    // Field mapping
                    $titleField = $dataModel->fields->where('slug', 'title')->first()
                        ?? $dataModel->fields->where('slug', 'name')->first();
                    $contentField = $dataModel->fields->where('slug', 'content')->first()
                        ?? $dataModel->fields->where('type', 'richtext')->first()
                        ?? $dataModel->fields->where('type', 'longtext')->first();
                    $imageField = $dataModel->fields->where('slug', 'featured_image')->first()
                        ?? $dataModel->fields->where('type', 'image')->first();
                    $dateField = $dataModel->fields->where('slug', 'published_date')->first()
                        ?? $dataModel->fields->where('type', 'date')->first();

                    $title = $record->data[$titleField->slug] ?? 'Untitled Post';
                    $content = $record->data[$contentField->slug] ?? '';
                    $excerpt = Str::limit(strip_tags($content), 150);
                    $image = $record->data[$imageField->slug] ?? null;
                    $date = isset($record->data[$dateField->slug])
                        ? \Carbon\Carbon::parse($record->data[$dateField->slug])->format('M d, Y')
                        : $record->created_at->format('M d, Y');
                @endphp

                <div class="col-md-10 mx-auto mb-5">
                    <article class="card border-0 shadow-sm overflow-hidden h-100 flex-md-row">
                        @if($image)
                            <div class="col-md-4 p-0 bg-light" style="min-height: 250px;">
                                <img src="{{ $image }}" alt="{{ $title }}" class="h-100 w-100" style="object-fit: cover;">
                            </div>
                        @endif

                        <div class="col p-4 d-flex flex-column position-static">
                            <div class="mb-2 text-muted small">{{ $date }}</div>
                            <h3 class="mb-3 font-weight-bold">{{ $title }}</h3>
                            <p class="card-text mb-auto text-muted">{{ $excerpt }}</p>
                            <a href="#" class="stretched-link btn btn-link px-0 mt-3 align-self-start">&rarr;</a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>

        @if($records->isEmpty())
            <div class="alert alert-light text-center py-5">
                <p class="mb-0 text-muted">No posts found.</p>
            </div>
        @endif
    </div>
@endif