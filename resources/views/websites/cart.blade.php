@extends('layouts.app')

@section('content')
    <div class="website-preview" style="font-family: 'Inter', sans-serif;">
        {{-- Website Header/Nav --}}
        <nav class="navbar navbar-expand-lg navbar-light bg-light shadow-sm mb-5">
            <div class="container">
                <a class="navbar-brand font-weight-bold" href="{{ route('public.site.home', $website->id) }}">
                    {{ $website->name }}
                </a>
                <div class="collapse navbar-collapse" id="siteNav">
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item">
                            <a class="nav-link" href="{{ route('public.site.home', $website->id) }}">Home</a>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <div class="container pb-5">
            <div class="row mb-4 align-items-center">
                <div class="col">
                    <h2 class="font-weight-bold mb-1">Your Shopping Cart</h2>
                    <p class="text-muted mb-0">Review your selected items</p>
                </div>
                <div class="col-auto">
                    <a href="{{ route('public.site.home', $website->id) }}" class="text-decoration-none">
                        <i class="bi bi-arrow-left"></i> Continue Shopping
                    </a>
                </div>
            </div>

            @if(count($cart) > 0)
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card border-0 shadow-sm mb-4 overflow-hidden">
                            <div class="table-responsive">
                                <table class="table mb-0">
                                    <thead class="bg-light">
                                        <tr>
                                            <th class="border-0 py-3 pl-4">Product</th>
                                            <th class="border-0 py-3">Price</th>
                                            <th class="border-0 py-3">Quantity</th>
                                            <th class="border-0 py-3">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($cart as $item)
                                            <tr>
                                                <td class="pl-4">
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-light rounded d-flex align-items-center justify-content-center mr-3"
                                                            style="width: 50px; height: 50px;">
                                                            <i class="bi bi-box text-muted"></i>
                                                        </div>
                                                        <h6 class="mb-0 font-weight-bold text-dark">{{ $item['name'] }}</h6>
                                                    </div>
                                                </td>
                                                <td class="align-middle">${{ number_format($item['price'], 2) }}</td>
                                                <td class="align-middle">
                                                    <input type="number" value="{{ $item['quantity'] }}" min="1"
                                                        class="form-control form-control-sm border-0 bg-light text-center"
                                                        style="width: 60px;" disabled>
                                                </td>
                                                <td class="align-middle font-weight-bold">
                                                    ${{ number_format($item['price'] * $item['quantity'], 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body p-4">
                                <h5 class="card-title font-weight-bold mb-4">Order Summary</h5>

                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Subtotal</span>
                                    <span class="font-weight-bold">${{ number_format($total, 2) }}</span>
                                </div>
                                <div class="d-flex justify-content-between mb-4">
                                    <span class="text-muted">Tax</span>
                                    <span class="text-small text-muted">Calculated at checkout</span>
                                </div>

                                <hr class="my-4">

                                <div class="d-flex justify-content-between mb-4">
                                    <span class="h5 font-weight-bold mb-0">Total</span>
                                    <span class="h5 font-weight-bold mb-0 text-primary">${{ number_format($total, 2) }}</span>
                                </div>

                                <form action="{{ route('checkout', $website->id) }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                        class="btn btn-primary btn-block py-3 font-weight-bold shadow-sm transition-hover">
                                        Proceed to Checkout
                                    </button>
                                    <div class="text-center mt-3">
                                        <small class="text-muted"><i class="bi bi-lock-fill"></i> Secure Checkout</small>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="text-center py-5">
                    <div class="mb-4">
                        <span class="d-inline-block p-4 rounded-circle bg-light text-muted">
                            <i class="bi bi-cart-x display-4"></i>
                        </span>
                    </div>
                    <h3 class="font-weight-bold">Your cart is empty</h3>
                    <p class="text-muted mb-4">Looks like you haven't added anything to your cart yet.</p>
                    <a href="{{ route('public.site.home', $website->id) }}" class="btn btn-primary px-4 py-2 shadow-sm">
                        Start Shopping
                    </a>
                </div>
            @endif
        </div>
    </div>
@endsection