@extends('layouts.app')

@section('content')
    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h1 class="font-weight-bold">Dropshipping Center</h1>
                <p class="text-muted">Search and import products directly from AliExpress.</p>
            </div>
            <a href="{{ route('sites.index') }}" class="btn btn-outline-secondary">← Back to Dashboard</a>
        </div>

        <!-- Search Section -->
        <div class="card shadow-sm border-0 mb-5">
            <div class="card-body p-4">
                <h5 class="font-weight-bold mb-3">Find Products</h5>
                <div class="input-group input-group-lg">
                    <input type="text" class="form-control"
                        placeholder="Search products (e.g. 'smart watch', 'yoga mat')..." name="q"
                        hx-get="{{ route('sites.dropshipping.search', $website) }}" hx-trigger="keyup changed delay:500ms"
                        hx-target="#search-results" hx-indicator="#loading-indicator">
                    <div class="input-group-append">
                        <button class="btn btn-primary" type="button">Search</button>
                    </div>
                </div>
                <div id="loading-indicator" class="htmx-indicator mt-3 text-center text-muted">
                    <div class="spinner-border spinner-border-sm text-primary" role="status"></div> Searching AliExpress...
                </div>
            </div>
        </div>

        <!-- Results Area -->
        <div id="search-results" class="mb-5"></div>

        <!-- Imported Products List -->
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white border-bottom-0 pt-4 px-4">
                <h5 class="font-weight-bold">Imported Products</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="px-4 border-top-0">Product</th>
                            <th class="border-top-0">Cost</th>
                            <th class="border-top-0">Retail</th>
                            <th class="border-top-0">Margin</th>
                            <th class="border-top-0">Supplier</th>
                            <th class="border-top-0">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($importedProducts as $product)
                            <tr>
                                <td class="px-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light rounded d-flex align-items-center justify-content-center mr-3"
                                            style="width: 48px; height: 48px;">
                                            📦
                                        </div>
                                        <div>
                                            <div class="font-weight-bold text-dark">{{ $product->name }}</div>
                                            <div class="small text-muted">ID: {{ $product->external_id }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>${{ number_format($product->cost_price, 2) }}</td>
                                <td>${{ number_format($product->price, 2) }}</td>
                                <td class="text-success">+${{ number_format($product->price - $product->cost_price, 2) }}</td>
                                <td>
                                    <a href="{{ $product->supplier_url }}" target="_blank" class="small text-decoration-none">
                                        AliExpress ↗
                                    </a>
                                </td>
                                <td>
                                    <span class="badge badge-success-soft text-success">Active</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    No dropshipping products imported yet. Start searching above!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($importedProducts->hasPages())
                <div class="card-footer bg-white">
                    {{ $importedProducts->links() }}
                </div>
            @endif
        </div>
    </div>

    <style>
        .badge-success-soft {
            background-color: #d1e7dd;
        }
    </style>
@endsection