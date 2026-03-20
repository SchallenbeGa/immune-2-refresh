@extends('layouts.app')

@section('content')
    <div class="container py-5 text-center">
        <div class="my-5">
            <i class="bi bi-check-circle text-success display-1"></i>
        </div>
        <h1 class="mb-3">Thank You!</h1>
        <p class="lead mb-5">Your payment was successful and your order is being processed.</p>

        <a href="{{ route('sites.show', $website) }}" class="btn btn-primary">Return to Store</a>
    </div>
@endsection