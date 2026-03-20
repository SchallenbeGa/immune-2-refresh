@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <h2 class="mb-4 font-bold">Appearance</h2>
                <p class="text-muted mb-4">Customize the look and feel of your website.</p>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-4">
                        <form action="{{ route('admin.appearance.update') }}" method="POST">
                            @csrf

                            {{-- Base Theme --}}
                            <div class="mb-5">
                                <label class="font-bold d-block mb-2" for="theme_base">Base Structure</label>
                                <p class="text-muted small">Choose the underlying layout and style engine.</p>
                                <div class="row">
                                    @foreach($themes as $key => $label)
                                        <div class="col-md-4">
                                            <div
                                                class="form-check card p-3 {{ $settings['theme_base'] === $key ? 'border-primary bg-light' : '' }}">
                                                <input class="form-check-input" type="radio" name="theme_base"
                                                    id="theme_{{ $key }}" value="{{ $key }}" {{ $settings['theme_base'] === $key ? 'checked' : '' }}>
                                                <label class="form-check-label font-bold w-100 stretched-link"
                                                    for="theme_{{ $key }}">
                                                    {{ $label }}
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Primary Color --}}
                            <div class="mb-5">
                                <label class="font-bold d-block mb-2" for="branding_primary_color">Brand Color</label>
                                <p class="text-muted small">Choose the primary color for buttons, links, and accents.</p>
                                <div class="d-flex align-items-center">
                                    <input type="color" class="form-control form-control-color" id="branding_primary_color"
                                        name="branding_primary_color" value="{{ $settings['primary_color'] }}"
                                        title="Choose your color" style="width: 100px;">
                                    <span class="ml-3 text-muted">{{ $settings['primary_color'] }}</span>
                                </div>
                            </div>

                            {{-- Font Family --}}
                            <div class="mb-5">
                                <label class="font-bold d-block mb-2" for="branding_font">Typography</label>
                                <p class="text-muted small">Select the font family for your website headings and body text.
                                </p>
                                <select class="form-select form-control" id="branding_font" name="branding_font"
                                    style="max-width: 300px;">
                                    @foreach($fonts as $key => $label)
                                        <option value="{{ $key }}" {{ $settings['font'] === $key ? 'selected' : '' }}>{{ $label }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="alert alert-info">
                                <small>
                                    <strong>Note:</strong> Changes apply immediately to the public site.
                                </small>
                            </div>

                            <div class="mt-4 pt-3 border-top">
                                <button type="submit" class="btn btn-primary btn-lg">Save Changes</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Preview Box (Simulated) --}}
                <div class="mt-5">
                    <h4 class="font-bold mb-3">Live Preview (Mockup)</h4>
                    <div class="card p-4 border-0 shadow-sm" style="font-family: {{ $settings['font'] }}">
                        <h2 style="color: {{ $settings['primary_color'] }}">Heading Style</h2>
                        <p>This is how your body text will look. It uses the selected font family.</p>
                        <button class="btn text-white" style="background-color: {{ $settings['primary_color'] }}">Button
                            Example</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection