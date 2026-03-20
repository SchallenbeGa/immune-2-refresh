@extends('layouts.app')

@section('content')
    <div class="container py-5 text-center">
        <div class="my-5">
            <i class="bi bi-x-circle text-danger display-1"></i>
        </div>
        <h1 class="mb-3">Payment Cancelled</h1>
        <p class="lead mb-5">You have cancelled the payment process. No charges were made.</p>

        <a href="{{ route('sites.show', $website) }}" class="btn btn-primary">Return to Store</a>
    </div>
@endsection