@if($customModel)
    <div class="shop-grid my-5">
        <div class="row">
            <div class="col-12 mb-4 text-center">
                <h2 class="font-weight-bold">{{ $customModel->name }}</h2>
                @if($customModel->description)
                    <p class="text-muted">{{ $customModel->description }}</p>
                @endif
            </div>

            @foreach($entries as $entry)
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border-0 shadow-sm product-card">
                        @php
                            // Helper to find field name by keyword or type
                            $findField = function ($keywords, $type = null) use ($customModel) {
                                $fields = collect($customModel->fields ?? []);
                                // First try by name/slug match
                                $match = $fields->first(function ($f) use ($keywords) {
                                    foreach ((array) $keywords as $k) {
                                        if (str_contains(strtolower($f['name']), $k))
                                            return true;
                                    }
                                    return false;
                                });
                                // Fallback by type
                                if (!$match && $type) {
                                    $match = $fields->firstWhere('type', $type);
                                }
                                return $match ? $match['name'] : null;
                            };

                            $imageKey = $findField(['image', 'photo', 'picture', 'url'], 'image');
                            $nameKey = $findField(['name', 'title', 'product'], 'text');
                            $priceKey = $findField(['price', 'cost', 'amount'], 'number');
                            $descKey = $findField(['description', 'desc', 'content'], 'textarea');

                            $imageUrl = $entry->data[$imageKey] ?? 'https://via.placeholder.com/400x300?text=No+Image';
                            $name = $entry->data[$nameKey] ?? 'Untitled Product';
                            $price = $entry->data[$priceKey] ?? '0.00';
                            $desc = $entry->data[$descKey] ?? '';
                        @endphp

                        <div class="card-img-top-wrapper" style="height: 250px; overflow: hidden;">
                            <img src="{{ $imageUrl }}" class="card-img-top h-100 w-100" alt="{{ $name }}"
                                style="object-fit: cover;">
                        </div>

                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title font-weight-bold mb-1">{{ $name }}</h5>
                            <p class="text-primary font-weight-bold mb-2">${{ number_format((float) $price, 2) }}</p>

                            @if($desc)
                                <p class="card-text text-muted small flex-grow-1">{{ Str::limit($desc, 60) }}</p>
                            @else
                                <div class="flex-grow-1"></div>
                            @endif

                            <button class="btn btn-primary btn-block add-to-cart-btn" data-id="{{ $entry->id }}"
                                data-name="{{ $name }}" data-price="{{ $price }}" data-image="{{ $imageUrl }}">
                                Add to Cart
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($entries->isEmpty())
            <div class="alert alert-light text-center py-5">
                <p class="mb-0 text-muted">No products available at the moment.</p>
            </div>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const buttons = document.querySelectorAll('.add-to-cart-btn');

            buttons.forEach(btn => {
                btn.addEventListener('click', function () {
                    const product = {
                        id: this.dataset.id,
                        name: this.dataset.name,
                        price: parseFloat(this.dataset.price),
                        image: this.dataset.image,
                        quantity: 1
                    };

                    addToCart(product);

                    // Visual feedback
                    const originalText = this.innerText;
                    this.innerText = 'Added!';
                    this.classList.remove('btn-primary');
                    this.classList.add('btn-success');

                    setTimeout(() => {
                        this.innerText = originalText;
                        this.classList.add('btn-primary');
                        this.classList.remove('btn-success');
                    }, 1500);
                });
            });

            function addToCart(product) {
                let cart = JSON.parse(localStorage.getItem('site_cart')) || [];
                const existing = cart.find(item => item.id === product.id);

                if (existing) {
                    existing.quantity += 1;
                } else {
                    cart.push(product);
                }

                localStorage.setItem('site_cart', JSON.stringify(cart));
                window.dispatchEvent(new Event('cart-updated')); // Notify other components
            }
        });
    </script>
@endif