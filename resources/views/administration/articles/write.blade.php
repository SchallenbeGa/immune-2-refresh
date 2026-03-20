@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row justify-content-center">
            <div class="col-md-10 col-lg-8">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h3 mb-0">Write New Article</h1>
                    <a href="{{ route('admin.list', 'articles') }}" class="btn btn-outline-secondary btn-sm">Cancel</a>
                </div>

                <div class="card shadow-sm"
                    style="background-color: var(--color-bg); border: 1px solid var(--color-form-border);">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.article.store') }}" method="POST">
                            @csrf

                            <!-- Title -->
                            <div class="mb-4">
                                <label for="title" class="form-label"
                                    style="font-weight: bold; color: var(--color-fg-muted);">Article Title</label>
                                <input type="text" name="title" id="title" class="form-control form-control-lg"
                                    placeholder="Enter a catchy title..." required autofocus
                                    style="font-weight: 600; font-size: 1.5rem;">
                            </div>

                            <div class="row g-3">
                                <!-- Slug -->
                                <div class="col-md-6 mb-3">
                                    <label for="slug" class="form-label">URL Slug</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light text-muted">/articles/</span>
                                        <input type="text" name="slug" id="slug" class="form-control"
                                            placeholder="post-slug" required>
                                    </div>
                                    <div class="form-text text-muted">Auto-generated from title.</div>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="type" class="form-label">Content Type</label>
                                    <select name="type" id="content_type" class="form-control form-select" required>
                                        @foreach($types as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Section -->
                                <div class="col-md-6 mb-3">
                                    <label for="section_id" class="form-label">Notebook / Section</label>
                                    <select name="section_id" id="section_id" class="form-control form-select">
                                        <option value="">(None)</option>
                                        @foreach($sections as $section)
                                            <option value="{{ $section->id }}">
                                                {{ $section->notebook ? $section->notebook->title . ' > ' : '' }}{{ $section->title }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <!-- Commerce Fields (Hidden unless Product) -->
                                <div class="col-12 mt-3" id="commerce-fields"
                                    style="display:none; padding: 20px; background: var(--color-bg-subtle); border-radius: 8px;">
                                    <h6 class="mb-3 font-bold">Commerce Details</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="form-label">Price ($)</label>
                                            <input type="number" step="0.01" name="price" class="form-control"
                                                placeholder="0.00">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">SKU</label>
                                            <input type="text" name="sku" class="form-control" placeholder="PROD-001">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="mb-4">
                                <label for="description" class="form-label">Short Description <small
                                        class="text-muted">(Optional)</small></label>
                                <textarea name="description" id="description" rows="3" class="form-control"
                                    placeholder="Brief summary..."></textarea>
                            </div>

                            <!-- Actions -->
                            <div class="d-flex justify-content-end align-items-center pt-3 border-top">
                                <span class="me-3 text-muted small">
                                    <i class="bi bi-eye-slash-fill"></i> Private Draft
                                </span>
                                <button type="submit" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2">
                                    <span>Start Writing</span>
                                    <i class="bi bi-arrow-right"></i>
                                </button>
                            </div>

                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const title = document.getElementById('title');
    const slug = document.getElementById('slug');
    const typeSelect = document.getElementById('content_type');
    const commerceFields = document.getElementById('commerce-fields');

    title.addEventListener('input', () => {
        const val = title.value.toLowerCase()
            .replace(/[^\w\s-]/g, '') // Remove special chars
            .replace(/\s+/g, '-')     // Replace spaces with -
            .replace(/-+/g, '-');     // Collapse dashes
        slug.value = val;
    });

    typeSelect.addEventListener('change', () => {
        if (typeSelect.value === 'product') {
            commerceFields.style.display = 'block';
        } else {
            commerceFields.style.display = 'none';
        }
    });
</script>
@endsection