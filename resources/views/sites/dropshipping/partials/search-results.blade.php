@if(count($results['products']) > 0)
    <div class="row g-4">
        @foreach($results['products'] as $item)
            <div class="col-md-3 mb-4">
                <div class="card h-100 shadow-sm border-0 hover-shadow transition">
                    <div style="height: 200px; background-image: url('{{ $item['image'] }}'); background-size: cover; background-position: center;"
                        class="card-img-top"></div>
                    <div class="card-body d-flex flex-column">
                        <h6 class="font-weight-bold text-truncate mb-2" title="{{ $item['name'] }}">{{ $item['name'] }}</h6>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-success font-weight-bold">${{ number_format($item['price'], 2) }}</span>
                            <small class="text-muted">Cost</small>
                        </div>
                        <div class="mt-auto">
                            <form action="{{ route('sites.dropshipping.import', $website) }}" method="POST">
                                @csrf
                                <input type="hidden" name="external_id" value="{{ $item['external_id'] }}">
                                <input type="hidden" name="name" value="{{ $item['name'] }}">
                                <input type="hidden" name="price" value="{{ $item['price'] }}">
                                <input type="hidden" name="image_url" value="{{ $item['image'] }}">
                                <input type="hidden" name="supplier_url" value="{{ $item['supplier_url'] }}">
                                <input type="hidden" name="description" value="{{ $item['description'] }}">

                                <button type="submit" class="btn btn-sm btn-outline-primary btn-block">
                                    Import Product
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="text-center mt-3">
        <small class="text-muted">Showing page {{ $results['current_page'] }} of
            {{ ceil($results['total_results'] / 12) }}</small>
    </div>
@else
    <div class="text-center py-5">
        <div class="text-muted mb-3" style="font-size: 2rem;">🔍</div>
        <p class="h5">No products found.</p>
        <p class="text-muted">Try a different search term.</p>
    </div>
@endif