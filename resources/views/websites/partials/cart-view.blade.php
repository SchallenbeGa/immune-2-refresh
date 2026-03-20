<div class="cart-view my-5" id="cart-app">
    <div class="container">
        <h2 class="font-weight-bold mb-4">Shopping Cart</h2>

        <div id="cart-items" class="mb-4">
            <!-- Items will be injected here via JS -->
            <div class="text-center py-5 loading-placeholder">
                <div class="spinner-border text-primary" role="status">
                    <span class="sr-only">Loading cart...</span>
                </div>
            </div>
        </div>

        <div id="cart-summary" class="row justify-content-end" style="display: none;">
            <div class="col-md-4">
                <div class="card bg-light border-0">
                    <div class="card-body">
                        <h5 class="font-weight-bold mb-3">Order Summary</h5>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal</span>
                            <span id="cart-subtotal">$0.00</span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span>Tax (Estimated)</span>
                            <span id="cart-tax">$0.00</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="h5 font-weight-bold">Total</span>
                            <span class="h5 font-weight-bold text-primary" id="cart-total">$0.00</span>
                        </div>
                        <button class="btn btn-primary btn-block btn-lg" onclick="checkout()">
                            Proceed to Checkout
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div id="empty-cart-message" class="text-center py-5" style="display: none;">
            <div class="mb-3" style="font-size: 3rem;">🛒</div>
            <h3>Your cart is empty</h3>
            <p class="text-muted">Looks like you haven't added anything yet.</p>
            <a href="/shop" class="btn btn-outline-primary mt-3">Start Shopping</a>
        </div>

        {{-- Checkout Actions --}}
        <div id="checkout-actions" class="mt-4" style="display: none;">
            @if($website->stripe_enabled ?? false)
                <form id="stripe-checkout-form" method="POST" action="{{ route('checkout', $website ?? 1) }}">
                    @csrf
                    <input type="hidden" name="items" id="checkout-items">

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="customer_email" class="form-control" required placeholder="your@email.com"
                            value="{{ Auth::user()->email ?? '' }}">
                    </div>

                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="customer_name" class="form-control" placeholder="John Doe"
                            value="{{ Auth::user()->name ?? '' }}">
                    </div>

                    <button type="submit" class="btn btn-success btn-lg btn-block">
                        <i class="bi bi-lock-fill mr-2"></i>
                        Proceed to Secure Checkout
                    </button>
                </form>
            @else
                <div class="alert alert-warning">
                    <strong>Payments not configured.</strong> The site owner needs to enable Stripe in their settings.
                </div>
            @endif
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        renderCart();

        // Listen for updates
        window.addEventListener('storage', renderCart);
        window.addEventListener('cart-updated', renderCart);
    });

    function renderCart() {
        const cart = JSON.parse(localStorage.getItem('site_cart')) || [];
        const container = document.getElementById('cart-items');
        const emptyMsg = document.getElementById('empty-cart-message'); // Changed from 'empty-cart' to 'empty-cart-message'
        const checkoutActions = document.getElementById('checkout-actions');
        const totalEl = document.getElementById('cart-total');
        const summary = document.getElementById('cart-summary'); // Added back for visibility control

        if (cart.length === 0) {
            container.innerHTML = '';
            container.style.display = 'none'; // Hide cart items container
            summary.style.display = 'none'; // Hide summary
            emptyMsg.style.display = 'block';
            if (checkoutActions) checkoutActions.style.display = 'none';
            return;
        }

        emptyMsg.style.display = 'none';
        container.style.display = 'block'; // Show cart items container
        summary.style.display = 'flex'; // Show summary
        if (checkoutActions) checkoutActions.style.display = 'block';

        let total = 0;
        let subtotal = 0; // To calculate subtotal for summary
        let itemsHtml = '';

        cart.forEach((item, index) => {
            const itemSubtotal = item.price * item.quantity;
            subtotal += itemSubtotal; // Accumulate subtotal
            total = subtotal; // Total will be subtotal + tax later

            itemsHtml += `
                <div class="d-flex align-items-center mb-3 p-3 border rounded bg-white">
                    <img src="${item.image}" class="mr-3" alt="${item.name}"
                        style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px;">
                    <div class="flex-grow-1">
                        <h6 class="mb-1">${item.name}</h6>
                        <p class="text-muted mb-1 small">$${item.price.toFixed(2)}</p>
                        <div class="d-flex align-items-center">
                            <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(${index}, -1)">-</button>
                            <span class="mx-3">${item.quantity}</span>
                            <button class="btn btn-sm btn-outline-secondary" onclick="updateQuantity(${index}, 1)">+</button>
                            <button class="btn btn-sm btn-link text-danger ml-3" onclick="removeItem(${index})">Remove</button>
                        </div>
                    </div>
                    <div class="text-right">
                        <strong>$${itemSubtotal.toFixed(2)}</strong>
                    </div>
                </div>
            `;
        });

        container.innerHTML = itemsHtml;
        updateTotals(subtotal);

        // Prepare checkout data
        const checkoutItems = cart.map(item => ({
            product_id: item.id,
            name: item.name,
            price: item.price,
            quantity: item.quantity
        }));

        const checkoutInput = document.getElementById('checkout-items');
        if (checkoutInput) {
            checkoutInput.value = JSON.stringify(checkoutItems);
        }
    }

    function updateTotals(subtotal) {
        const tax = subtotal * 0.10; // 10% tax placeholder
        const total = subtotal + tax;

        document.getElementById('cart-subtotal').innerText = '$' + subtotal.toFixed(2);
        document.getElementById('cart-tax').innerText = '$' + tax.toFixed(2);
        document.getElementById('cart-total').innerText = '$' + total.toFixed(2);
    }

    window.updateQuantity = function (index, change) {
        let cart = JSON.parse(localStorage.getItem('site_cart')) || [];
        if (cart[index]) {
            cart[index].quantity += change;
            if (cart[index].quantity < 1) cart[index].quantity = 1;
            localStorage.setItem('site_cart', JSON.stringify(cart));
            renderCart();
        }
    };

    window.removeItem = function (index) {
        let cart = JSON.parse(localStorage.getItem('site_cart')) || [];
        cart.splice(index, 1);
        localStorage.setItem('site_cart', JSON.stringify(cart));
        renderCart();
        window.dispatchEvent(new Event('cart-updated'));
    };
</script>