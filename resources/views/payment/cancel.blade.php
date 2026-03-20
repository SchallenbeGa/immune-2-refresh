@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <div class="mb-4" style="font-size: 5rem;">❌</div>
                <h1 class="mb-3">Payment Cancelled</h1>
                <p class="text-muted mb-4">Your payment was cancelled. No charges were made to your account.</p>

                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Order #{{ $order->order_number }}</h5>
                        <p class="mb-0"><strong>Status:</strong> <span class="badge badge-secondary">Cancelled</span></p>
                    </div>
                </div>

                <p class="mb-4">You can try again or continue browsing.</p>

                <a href="/" class="btn btn-primary">Return to Shop</a>
            </div>
        </div>
    </div>
@endsection