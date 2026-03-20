@extends('layouts.app_admin')

@section('content')
    <div class="container py-4">
        <div class="row dashboard">
            <div class="col-md-3 sidebar-over" id="sidebar">
                @include('administration.partials.sidebar')
            </div>

            <div class="col-md-9" id="admin-content">
                <h2 class="mb-4 font-bold">Menu Builder</h2>

                <div class="row">
                    {{-- Menu List (Drag & Drop) --}}
                    <div class="col-md-7">
                        <div class="card shadow-sm border-0">
                            <div class="card-header bg-white font-bold py-3">
                                Main Navigation (Navbar)
                            </div>
                            <div class="card-body p-0">
                                <ul id="menu-list" class="list-group list-group-flush">
                                    @foreach($items as $item)
                                        <li class="list-group-item d-flex justify-content-between align-items-center"
                                            data-id="{{ $item->id }}">
                                            <div class="d-flex align-items-center">
                                                <span class="mr-3 text-muted" style="cursor: move;">☰</span>
                                                <div>
                                                    <strong>{{ $item->label }}</strong>
                                                    <small class="text-muted d-block">{{ $item->url }}</small>
                                                </div>
                                            </div>
                                            <form action="{{ route('admin.menus.destroy', $item->id) }}" method="POST"
                                                onsubmit="return confirm('Remove this item?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-link text-danger">&times;</button>
                                            </form>
                                        </li>
                                    @endforeach
                                </ul>
                                @if($items->isEmpty())
                                    <div class="p-4 text-center text-muted">No items in menu</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Add New Item Form --}}
                    <div class="col-md-5">
                        <div class="card shadow-sm border-0 bg-light">
                            <div class="card-body">
                                <h5 class="font-bold mb-3">Add Menu Item</h5>
                                <form action="{{ route('admin.menus.store') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="location" value="navbar">
                                    <input type="hidden" name="type" value="custom">
                                    {{-- For now type is custom, later can be select --}}

                                    <div class="mb-3">
                                        <label class="form-label">Label</label>
                                        <input type="text" name="label" class="form-control" placeholder="e.g. About Us"
                                            required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Link (URL)</label>
                                        <input type="text" name="url" class="form-control"
                                            placeholder="e.g. /about or https://google.com" required>
                                    </div>

                                    <button type="submit" class="btn btn-primary w-100">Add to Menu</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
    <script>
        // Initialize Sortable
        const el = document.getElementById('menu-list');
        if (el) {
            new Sortable(el, {
                animation: 150,
                handle: 'span', // Handle for dragging
                onEnd: function (evt) {
                    // Get new order
                    const items = [];
                    el.querySelectorAll('li').forEach((li, index) => {
                        items.push({
                            id: li.getAttribute('data-id'),
                            order: index
                        });
                    });

                    // Send to server
                    fetch('{{ route("admin.menus.reorder") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                        },
                        body: JSON.stringify({ items: items })
                    });
                }
            });
        }
    </script>
@endsection