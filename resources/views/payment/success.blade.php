@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 text-center">
                <div class="mb-4" style="font-size: 5rem;">✅</div>
                <h1 class="mb-3">Payment Successful!</h1>
                <p class="text-muted mb-4">Thank you for your order. We've received your payment and will process your order
                    shortly.</p>

                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">Order #{{ $order->order_number }}</h5>
                        <p class="mb-1"><strong>Total:</strong> ${{ number_format($order->total, 2) }}</p>
                        <p class="mb-0"><strong>Status:</strong> <span
                                class="badge badge-success">{{ ucfirst($order->status) }}</span></p>
                    </div>
                </div>

                <p class="small text-muted">A confirmation email has been sent to {{ $order->customer_email }}</p>

                <a href="/" class="btn btn-primary">Continue Shopping</a>
            </div>
        </div>
    </div>
@endsection