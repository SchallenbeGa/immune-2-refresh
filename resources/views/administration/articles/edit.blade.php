@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">Edit Article</h1>
                    <a href="{{ route('admin.list', 'articles') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                </div>

                <div class="card shadow-sm"
                    style="background-color: var(--color-bg); border: 1px solid var(--color-form-border);">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.article.update', $article->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <!-- Title -->
                            <div class="mb-4">
                                <label for="title" class="form-label"
                                    style="font-weight: bold; color: var(--color-fg-muted);">Article Title</label>
                                <input type="text" name="title" id="title" class="form-control form-control-lg"
                                    placeholder="Enter a catchy title..." required
                                    value="{{ old('title', $translation->title ?? '') }}"
                                    style="font-weight: 600; font-size: 1.5rem;">
                            </div>

                            <div class="row g-3">
                                <!-- Slug -->
                                <div class="col-md-6 mb-3">
                                    <label for="slug" class="form-label">URL Slug</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted">/articles/</span>
                                        <input type="text" name="slug" id="slug" class="form-control"
                                            placeholder="post-slug" required
                                            value="{{ old('slug', $translation->slug ?? '') }}">
                                    </div>
                                </div>

                                <!-- Section -->
                                <div class="col-md-6 mb-3">
                                    <label for="section_id" class="form-label">Section / Notebook</label>
                                    <select name="section_id" id="section_id" class="form-control form-select">
                                        <option value="">Draft (No Section)</option>
                                        @foreach($sections as $section)
                                            <option value="{{ $section->id }}" {{ ($article->section_id == $section->id) ? 'selected' : '' }}>
                                                {{ $section->notebook ? $section->notebook->title . ' > ' : '' }}{{ $section->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="type" class="form-label">Content Type</label>
                                    <select name="type" id="content_type" class="form-control form-select" required>
                                        @foreach($types as $key => $label)
                                            <option value="{{ $key }}" {{ $article->type === $key ? 'selected' : '' }}>
                                                {{ $label }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Commerce Fields (Hidden unless Product) -->
                                <div class="col-12 mt-3" id="commerce-fields"
                                    style="display:{{ $article->type === 'product' ? 'block' : 'none' }}; padding: 20px; background: var(--color-bg-subtle); border-radius: 8px;">
                                    <h6 class="mb-3 font-bold">Commerce Details</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="form-label">Price ($)</label>
                                            <input type="number" step="0.01" name="price" class="form-control"
                                                placeholder="0.00" value="{{ old('price', $article->price) }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">SKU</label>
                                            <input type="text" name="sku" class="form-control" placeholder="PROD-001"
                                                value="{{ old('sku', $article->sku) }}">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="mb-4">
                                <label for="description" class="form-label">Short Description <small
                                        class="text-muted">(Optional)</small></label>
                                <textarea name="description" id="description" rows="3" class="form-control"
                                    placeholder="Brief summary...">{{ old('description', $translation->description ?? '') }}</textarea>
                            </div>

                            <!-- Actions -->
                            <div class="text-muted small">
                                <span class="badge bg-secondary">ID: {{ $article->id }}</span>
                                <span class="ms-2">Created: {{ $article->created_at->format('M d, Y') }}</span>
                            </div>
                            <div>
                                <a href="#" onclick="window.open('/{{ $translation->slug }}', '_blank')"
                                    class="btn btn-outline-primary me-2">
                                    Open Visual Editor ↗
                                </a>
                                <button type="submit" class="btn btn-primary px-4">
                                    Save Changes
                                </button>
                            </div>
                    </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
    </div>

    <script>
        const typeSelect = document.getElementById('content_type');
        const commerceFields = document.getElementById('commerce-fields');

        if (typeSelect && commerceFields) {
            typeSelect.addEventListener('change', () => {
                if (typeSelect.value === 'product') {
                    commerceFields.style.display = 'block';
                } else {
                    commerceFields.style.display = 'none';
                }
            });
        }
    </script>
@endsection