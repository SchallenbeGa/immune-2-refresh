@extends('layouts.app_admin')

@section('content')
    <div class="container">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2 class="mb-0 font-bold">Products</h2>
                    <div class="d-flex gap-2 align-items-center">
                        <form id="bulk-delete-products-form" action="{{ route('admin.products.bulk-destroy') }}"
                            method="POST" class="d-inline-flex align-items-center gap-2" style="display:none !important;"
                            onsubmit="return confirm('Are you sure you want to delete the selected products?');">
                            @csrf
                            <input type="hidden" name="ids" id="bulk-delete-product-ids">
                            <button type="submit" class="btn btn-sm btn-danger">Delete Selected</button>
                        </form>
                        <a href="{{ route('article.write') }}" class="btn btn-primary"
                            style="background-color: var(--color-primary); border:none;">
                            + New Product
                        </a>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th class="border-0 py-3 pl-4" style="width: 40px;"><input type="checkbox"
                                            id="select-all-products"></th>
                                    <th class="border-0 py-3 pl-4">Product Name</th>
                                    <th class="border-0 py-3">SKU</th>
                                    <th class="border-0 py-3">Price</th>
                                    <th class="border-0 py-3">Status</th>
                                    <th class="border-0 py-3 text-right pr-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($items as $product)
                                    @php
                                        $trans = $product->translations->first();
                                        $title = $trans ? $trans->title : 'Untitled';
                                        $slug = $trans ? $trans->slug : '-';
                                    @endphp
                                    <tr>
                                        <td class="align-middle pl-4"><input type="checkbox" class="product-checkbox"
                                                value="{{ $product->id }}"></td>
                                        <td class="align-middle pl-4 font-weight-bold">
                                            {{ $title }}
                                        </td>
                                        <td class="align-middle text-muted small">
                                            {{ $product->sku ?? '-' }}
                                        </td>
                                        <td class="align-middle font-weight-bold">
                                            ${{ number_format($product->price ?? 0, 2) }}
                                        </td>
                                        <td class="align-middle">
                                            @if($product->is_public)
                                                <span class="badge badge-success px-2 py-1">Active</span>
                                            @else
                                                <span class="badge badge-secondary px-2 py-1">Draft</span>
                                            @endif
                                        </td>
                                        <td class="align-middle text-right pr-4">
                                            <a href="{{ route('admin.article.edit', $product->id) }}"
                                                class="btn btn-sm btn-outline-primary mr-2">
                                                ⚙️ Edit
                                            </a>
                                            <a href="/{{ $slug }}" target="_blank" class="btn btn-sm btn-primary">
                                                View ↗
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center py-5 text-muted">
                                            No products found. Start selling by adding one!
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-3">
                    {{ $items->links() }}
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const selectAllProducts = document.getElementById('select-all-products');
            const productCheckboxes = document.querySelectorAll('.product-checkbox');
            const bulkDeleteForm = document.getElementById('bulk-delete-products-form');
            const bulkDeleteIds = document.getElementById('bulk-delete-product-ids');

            function updateBulkActions() {
                const checked = document.querySelectorAll('.product-checkbox:checked');
                if (checked.length > 0) {
                    bulkDeleteForm.style.setProperty('display', 'inline-flex', 'important');
                } else {
                    bulkDeleteForm.style.setProperty('display', 'none', 'important');
                }

                const ids = Array.from(checked).map(cb => cb.value);
                bulkDeleteIds.value = ids.join(',');
            }

            if (selectAllProducts) {
                selectAllProducts.addEventListener('change', function () {
                    productCheckboxes.forEach(cb => cb.checked = this.checked);
                    updateBulkActions();
                });
            }

            productCheckboxes.forEach(cb => {
                cb.addEventListener('change', function () {
                    if (!this.checked) {
                        if (selectAllProducts) selectAllProducts.checked = false;
                    } else {
                        if (selectAllProducts && document.querySelectorAll('.product-checkbox:checked').length === productCheckboxes.length) {
                            selectAllProducts.checked = true;
                        }
                    }
                    updateBulkActions();
                });
            });
        })();
    </script>
@endsection