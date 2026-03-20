@props(['modelId' => null, 'editable' => false, 'dynamicData' => null])

@php
    $posts = collect();
    $model = null;
    $singlePost = null;

    if ($modelId) {
        $model = \App\Domains\Platform\Models\CustomModel::find($modelId);
        if ($model) {
            // Check for single post view via dynamicData
            $postId = $dynamicData['param'] ?? null;

            if ($postId) {
                // Try to find the specific post
                // We assume the param is the ID for now
                $singlePost = $model->entries()->find($postId);
            }

            if (!$singlePost) {
                // Fetch latest records for list view
                $posts = $model->entries()->latest()->take(6)->get();
            }
        }
    }
@endphp

<div class="container py-5">
    @if($model)
        @if($singlePost)
            {{-- Single Post View --}}
            @php
                $data = $singlePost->data ?? [];
                $title = $data['title'] ?? $data['name'] ?? 'Untitled';
                $content = $data['content'] ?? $data['description'] ?? '';
                $image = $data['image'] ?? null;
                $date = $singlePost->created_at->format('M d, Y');
            @endphp
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="mb-4">
                        <a href="{{ url()->current() == url()->previous() ? substr(url()->current(), 0, strrpos(url()->current(), '/')) : url()->previous() }}"
                            class="btn btn-link px-0 text-muted">
                            &larr; Back to {{ $model->name }}
                        </a>
                    </div>

                    @if($image)
                        <img src="{{ $image }}" class="img-fluid rounded shadow-sm mb-4 w-100" alt="{{ $title }}"
                            style="max-height: 500px; object-fit: cover;">
                    @endif

                    <h1 class="font-weight-bold mb-3">{{ $title }}</h1>
                    <p class="text-muted mb-4">Published on {{ $date }}</p>

                    <div class="prose">
                        {!! $content !!}
                    </div>
                </div>
            </div>

        @else
            {{-- List View --}}
            <h2 class="text-center mb-5">Latest from {{ $model->name }}</h2>

            @if($posts->isEmpty())
                <div class="alert alert-info text-center">
                    <p class="mb-0">No posts found.</p>
                    @if($editable)
                        <p class="small mt-2">Add records to the "{{ $model->name }}" Data Model to see them here.</p>
                    @endif
                </div>
            @else
                <div class="row">
                    @foreach($posts as $post)
                        @php
                            $data = $post->data ?? [];
                            $title = $data['title'] ?? $data['name'] ?? 'Untitled';
                            $excerpt = $data['excerpt'] ?? $data['description'] ?? Str::limit(strip_tags($data['content'] ?? ''), 100);
                            $image = $data['image'] ?? 'https://via.placeholder.com/400x250';
                            $date = $post->created_at->format('M d, Y');

                            // Construct URL: current URL + / + post ID
                            // Warning: If we are already deep? No, list view is usually root.
                            // If we are at /site/1/blog, we want /site/1/blog/{id}
                            // We strip query params if any.
                            $postUrl = url()->current() . '/' . $post->id;
                        @endphp
                        <div class="col-md-4 mb-4">
                            <div class="card h-100 border-0 shadow-sm">
                                <img src="{{ $image }}" class="card-img-top" alt="{{ $title }}"
                                    style="height: 200px; object-fit: cover;">
                                <div class="card-body">
                                    <small class="text-muted">{{ $date }}</small>
                                    <h5 class="card-title mt-2">{{ $title }}</h5>
                                    <p class="card-text text-muted small">{{ $excerpt }}</p>
                                    <a href="{{ $postUrl }}" class="btn btn-link px-0 stretched-link">Read More &rarr;</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif
    @else
        <div class="alert alert-warning text-center">
            Blog Data Model not connected.
        </div>
    @endif
</div>