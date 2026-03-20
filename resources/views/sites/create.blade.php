@extends('layouts.app')

@section('content')
    <div class="py-5 bg-white min-vh-100">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="text-center mb-5">
                        <h1 class="h2 font-weight-bold mb-2">Create New Website</h1>
                        <p class="text-muted">Give your website a name to get started</p>
                    </div>

                    @if ($errors->any())
                        <div class="alert alert-danger mb-4">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                        <div class="card-body p-5">
                            <form action="{{ route('sites.store') }}" method="POST">
                                @csrf
                                <div class="form-group mb-4">
                                    <label class="font-weight-bold mb-2">Website Name</label>
                                    <input type="text" name="name" class="form-control form-control-lg"
                                        placeholder="e.g. My Portfolio" value="{{ old('name') }}" required autofocus>
                                    <small class="text-muted">You can change this later</small>
                                </div>

                                <button type="submit" class="btn btn-primary btn-lg btn-block shadow-sm"
                                    style="border-radius: 12px;">
                                    Create & Start Building →
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <a href="{{ route('sites.index') }}" class="text-muted">
                            ← Back to My Sites
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection