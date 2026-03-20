@extends('layouts.app')

@section('content')
    <div class="container py-4">
        <div class="mb-4">
            <a href="{{ route('sites.orders.index', $website) }}" class="btn btn-link">&larr; Back to Orders</a>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Order {{ $order->order_number }}</h5>
                        <span
                            class="badge badge-{{ $order->status === 'delivered' ? 'success' : ($order->status === 'cancelled' ? 'danger' : 'primary') }} badge-lg">
                            {{ ucfirst($order->status) }}
                        </span>
                    </div>
                    <div class="card-body">
                        <h6 class="font-weight-bold mb-3">Order Items</h6>
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Qty</th>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($order->items as $item)
                                    <tr>
                                        <td>
                                            {{ $item['name'] }}
                                            @if(!empty($item['external_id']))
                                                <br>
                                                <a href="https://www.aliexpress.com/item/{{ $item['external_id'] }}.html"
                                                    target="_blank" class="badge badge-warning text-dark small">
                                                    <i class="bi bi-box-seam"></i> Fulfill on AliExpress
                                                </a>
                                            @endif
                                        </td>
                                        <td>${{ number_format($item['price'], 2) }}</td>
                                        <td>{{ $item['quantity'] }}</td>
                                        <td>${{ number_format($item['price'] * $item['quantity'], 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-right"><strong>Total:</strong></td>
                                    <td><strong>${{ number_format($order->total, 2) }}</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                @if($order->notes)
                    <div class="card mb-4">
                        <div class="card-header">
                            <h6 class="mb-0">Notes</h6>
                        </div>
                        <div class="card-body">
                            {{ $order->notes }}
                        </div>
                    </div>
                @endif
            </div>

            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Customer Information</h6>
                    </div>
                    <div class="card-body">
                        <p><strong>Name:</strong> {{ $order->customer_name ?? 'N/A' }}</p>
                        <p><strong>Email:</strong> {{ $order->customer_email }}</p>

                        @if($order->shipping_address)
                            <hr>
                            <strong>Shipping Address:</strong>
                            <p class="mb-0 small">
                                {{ $order->shipping_address['line1'] ?? '' }}<br>
                                @if(isset($order->shipping_address['line2']))
                                    {{ $order->shipping_address['line2'] }}<br>
                                @endif
                                {{ $order->shipping_address['city'] ?? '' }}, {{ $order->shipping_address['state'] ?? '' }}
                                {{ $order->shipping_address['postal_code'] ?? '' }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <h6 class="mb-0">Payment Information</h6>
                    </div>
                    <div class="card-body">
                        @if($order->payment)
                            <p><strong>Status:</strong> <span
                                    class="badge badge-success">{{ ucfirst($order->payment->status) }}</span></p>
                            <p><strong>Amount:</strong> ${{ number_format($order->payment->amount, 2) }}</p>
                            <p class="small text-muted">Payment ID: {{ $order->payment->stripe_payment_intent_id }}</p>
                        @else
                            <p class="text-muted">No payment recorded</p>
                        @endif
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h6 class="mb-0">Actions</h6>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('sites.orders.updateStatus', [$website, $order]) }}"
                            class="mb-3">
                            @csrf
                            <label class="small">Update Status</label>
                            <div class="input-group">
                                <select name="status" class="form-control form-control-sm">
                                    <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending
                                    </option>
                                    <option value="processing" {{ $order->status === 'processing' ? 'selected' : '' }}>
                                        Processing</option>
                                    <option value="shipped" {{ $order->status === 'shipped' ? 'selected' : '' }}>Shipped
                                    </option>
                                    <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>Delivered
                                    </option>
                                    <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>Cancelled
                                    </option>
                                </select>
                                <div class="input-group-append">
                                    <button type="submit" class="btn btn-sm btn-primary">Update</button>
                                </div>
                            </div>
                        </form>

                        @if($order->payment && $order->payment->status !== 'refunded')
                            <form method="POST" action="{{ route('sites.orders.refund', [$website, $order]) }}"
                                onsubmit="return confirm('Are you sure you want to refund this order?')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-danger btn-block">Process Refund</button>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection