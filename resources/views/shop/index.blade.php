@extends('layouts.app')

@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-5">
        <h1 class="display-4 font-bold title-underline" style="font-size: 2.5rem;">Shop</h1>
        {{-- Categories filter could go here --}}
    </div>

    <div class="row g-4">
        @forelse($products as $product)
            @php 
                $trans = $product->translations->first();
                $title = $trans ? $trans->title : 'Untitled Product';
                $slug = $trans ? $trans->slug : '#';
                // Placeholder image logic
                $image = 'https://placehold.co/600x400';
            @endphp
            <div class="col-md-4 col-lg-3 d-flex align-items-stretch">
                <div class="card w-100 shadow-sm border-0 transition-hover" style="border-radius: 12px; overflow: hidden;">
                    <a href="/{{ $slug }}" class="text-decoration-none text-dark">
                        <div style="height: 200px; background: #eee; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                             {{-- If content has image block, try to extract? For now, placeholder --}}
                            <img src="{{ $image }}" alt="{{ $title }}" style="width: 100%; height: 100%; object-fit: cover;">
                        </div>
                        <div class="card-body">
                            <h5 class="card-title font-bold mb-1">{{ $title }}</h5>
                            <p class="text-primary font-bold h5 mb-2">${{ number_format($product->price ?? 0, 2) }}</p>
                        </div>
                    </a>
                    <div class="card-footer bg-white border-0 pb-3 text-center">
                        <button class="btn btn-outline-primary w-100 rounded-pill">View Product</button>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12 text-center py-5">
                <h3 class="text-muted">New collection coming soon.</h3>
                <p>Stay tuned for updates.</p>
            </div>
        @endforelse
    </div>

    <div class="mt-5 d-flex justify-content-center">
        {{ $products->links() }}
    </div>
</div>

<style>
    .transition-hover { transition: transform 0.2s; }
    .transition-hover:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1) !important; }
</style>
@endsection
