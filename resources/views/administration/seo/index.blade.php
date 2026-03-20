@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <h2 class="font-bold mb-4">Global SEO Settings</h2>

                <div class="card shadow-sm border-0 p-4">
                    <form action="{{ route('admin.seo.update') }}" method="POST">
                        @csrf

                        <div class="form-group mb-4">
                            <label class="font-bold mb-2">Site Name (Title)</label>
                            <input type="text" name="site_name" class="form-control" value="{{ $seo['site_name'] }}">
                            <small class="text-muted">Appears in the browser tab and search results.</small>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-bold mb-2">Meta Description</label>
                            <textarea name="site_description" class="form-control"
                                rows="3">{{ $seo['site_description'] }}</textarea>
                            <small class="text-muted">A brief summary of your site for search engines.</small>
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-bold mb-2">Keywords (Comma separated)</label>
                            <input type="text" name="site_keywords" class="form-control"
                                value="{{ $seo['site_keywords'] }}">
                        </div>

                        <div class="form-group mb-4">
                            <label class="font-bold mb-2">Social Sharing Image URL</label>
                            <input type="text" name="social_image" class="form-control" value="{{ $seo['social_image'] }}"
                                placeholder="https://...">
                            <small class="text-muted">Recommended size: 1200x630px.</small>
                        </div>

                        <button type="submit" class="btn btn-primary font-bold"
                            style="background-color: var(--color-primary); border-color: var(--color-primary);">
                            Save SEO Settings
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection