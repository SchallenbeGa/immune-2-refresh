@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <h2 class="mb-4 font-bold">Project Features</h2>
                <p class="text-muted mb-4">Toggle features on or off to simplify your project. Disabled features will be
                    hidden from the interface.</p>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.features.update') }}" method="POST">
                            @csrf

                            {{-- Authentication --}}
                            <div class="form-check form-switch mb-4 p-3 bg-light rounded"
                                style="display:flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <label class="form-check-label font-bold d-block" for="feature_auth"
                                        style="font-size: 1.1rem">Authentication System</label>
                                    <small class="text-muted">Allow users to Sign Up and Log In. Disable for simple
                                        portfolios.</small>
                                </div>
                                <input class="form-check-input" type="checkbox" id="feature_auth" name="feature_auth"
                                    style="width: 3em; height: 1.5em;" {{ $features['auth'] ? 'checked' : '' }}>
                            </div>

                            {{-- Commerce --}}
                            <div class="form-check form-switch mb-4 p-3 bg-light rounded"
                                style="display:flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <label class="form-check-label font-bold d-block" for="feature_commerce"
                                        style="font-size: 1.1rem">Commerce Engine</label>
                                    <small class="text-muted">Enable Products, Shopping Cart, and checkout flows. Disable if
                                        you aren't selling anything.</small>
                                </div>
                                <input class="form-check-input" type="checkbox" id="feature_commerce"
                                    name="feature_commerce" style="width: 3em; height: 1.5em;" {{ $features['commerce'] ? 'checked' : '' }}>
                            </div>

                            {{-- Blog / Articles --}}
                            <div class="form-check form-switch mb-4 p-3 bg-light rounded"
                                style="display:flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <label class="form-check-label font-bold d-block" for="feature_blog"
                                        style="font-size: 1.1rem">Blog & Articles</label>
                                    <small class="text-muted">Enable Blog Posts and CMS Articles.</small>
                                </div>
                                <input class="form-check-input" type="checkbox" id="feature_blog" name="feature_blog"
                                    style="width: 3em; height: 1.5em;" {{ $features['blog'] ? 'checked' : '' }}>
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection