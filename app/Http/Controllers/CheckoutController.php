<?php

namespace App\Http\Controllers;

use App\Domains\Commerce\Models\Order;
use App\Domains\Publishing\Models\Website;
use App\Services\StripeService;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function checkout(Request $request, Website $website)
    {
        // 1. Validate Cart/Input
        $data = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.name' => 'required|string',
            'items.*.price' => 'required|numeric|min:0',
            'items.*.quantity' => 'required|integer|min:1',
            'customer_email' => 'required|email',
            'customer_name' => 'required|string',
            // Add address fields as needed
        ]);

        // 2. Calculate Total
        $total = 0;
        foreach ($data['items'] as $item) {
            $total += $item['price'] * $item['quantity'];
        }

        // 3. Create Pending Order
        $order = $website->orders()->create([
            'user_id' => null, // Guest checkout for now
            'status' => 'pending',
            'currency' => 'usd', // Defaulting to USD for now, should come from site settings
            'total' => $total,
            'items' => $data['items'],
            'customer_email' => $data['customer_email'],
            'customer_name' => $data['customer_name'],
        ]);

        try {
            // 4. Create Stripe Session
            $stripe = new StripeService($website);
            $session = $stripe->createCheckoutSession(
                $order,
                route('public.checkout.success', ['website' => $website->id]),
                route('public.checkout.cancel', ['website' => $website->id])
            );

            return response()->json(['url' => $session->url]);

        } catch (\Exception $e) {
            // If Stripe fails, mark order as cancelled or log it?
            // For now just error out
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function success(Website $website)
    {
        return view('sites.checkout.success', compact('website'));
    }

    public function cancel(Website $website)
    {
        return view('sites.checkout.cancel', compact('website'));
    }
}
