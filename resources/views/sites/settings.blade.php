@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-0">
                        <h4 class="font-weight-bold">Site Settings: {{ $website->name }}</h4>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('sites.settings.update', $website->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="form-group mb-4">
                                <label for="custom_domain" class="font-weight-bold">Custom Domain</label>
                                <input type="text" name="custom_domain" id="custom_domain" class="form-control"
                                    placeholder="e.g. mywebsite.com"
                                    value="{{ old('custom_domain', $website->custom_domain) }}">
                                <small class="text-muted">Enter your domain name. You will need to configure DNS records
                                    (CNAME) pointing to our servers.</small>
                            </div>

                            <hr>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('sites.index') }}" class="btn btn-light">Cancel</a>
                                <button type="submit" class="btn btn-primary">Save Settings</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection