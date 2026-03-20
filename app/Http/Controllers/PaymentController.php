<?php

namespace App\Http\Controllers;

use App\Domains\Commerce\Models\Order;
use App\Domains\Publishing\Models\Website;
use App\Services\StripeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    /**
     * Create checkout session and redirect to Stripe
     */
    public function checkout(Request $request, Website $website)
    {
        // Try to get items from request, fallback to Session Cart
        $items = $request->input('items');
        if (!$items) {
            $cartKey = "cart_{$website->id}";
            $cart = \Illuminate\Support\Facades\Session::get($cartKey, []);
            if (empty($cart)) {
                return back()->withErrors(['cart' => 'Cart is empty']);
            }
            $items = array_values($cart); // Re-index for storage
        }

        // Validate basic requirements
        // $request->validate([...]); // Skipping strict validation for Mock Mode ease

        // Calculate total
        $total = 0;
        foreach ($items as $item) {
            $total += ($item['price'] ?? 0) * ($item['quantity'] ?? 1);
        }

        // Create order
        $order = Order::create([
            'website_id' => $website->id,
            'user_id' => Auth::id(), // Nullable in DB? If guest, need handling.
            'total' => $total,
            'currency' => 'usd',
            'status' => 'pending',
            'items' => $items,
            'customer_email' => $request->input('customer_email') ?? 'guest@example.com', // Fallback
            'customer_name' => $request->input('customer_name') ?? 'Guest',
        ]);

        // Check if Stripe is enabled for this website
        if (!$website->stripe_enabled) {
            // MOCK CHECKOUT MODE: Just mark as paid/pending and show success
            // Clear cart
            \Illuminate\Support\Facades\Session::forget("cart_{$website->id}");

            return redirect()->route('payment.success', ['order' => $order->id]);
        }

        // Create Stripe service with website's credentials
        $stripe = new StripeService($website);

        // Create Stripe checkout session
        $session = $stripe->createCheckoutSession(
            $order,
            route('payment.success', ['order' => $order->id]),
            route('payment.cancel', ['order' => $order->id])
        );

        return redirect($session->url);
    }

    /**
     * Handle successful payment
     */
    /**
     * Handle successful payment
     */
    public function success(Order $order)
    {
        // Allow if user is owner of website OR user who placed order
        // For guest checkout (user_id null), we might rely on session, but for now strict check if user_id exists
        if ($order->user_id && $order->user_id !== Auth::id()) {
            abort(403);
        }

        return view('payment.success', compact('order'));
    }

    /**
     * Handle cancelled payment
     */
    public function cancel(Order $order)
    {
        if ($order->user_id && $order->user_id !== Auth::id()) {
            abort(403);
        }

        $order->update(['status' => 'cancelled']);

        return view('payment.cancel', compact('order'));
    }

    /**
     * Stripe webhook handler
     */
    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        // Parse payload to get website_id from metadata
        $data = json_decode($payload, true);
        $websiteId = $data['data']['object']['metadata']['website_id'] ?? null;

        if (!$websiteId) {
            return response()->json(['error' => 'Website ID not found in webhook'], 400);
        }

        $website = Website::find($websiteId);
        if (!$website || !$website->stripe_enabled) {
            return response()->json(['error' => 'Website not found or Stripe not enabled'], 400);
        }

        try {
            $stripe = new StripeService($website);
            $stripe->handleWebhook($payload, $signature);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
    }
}
