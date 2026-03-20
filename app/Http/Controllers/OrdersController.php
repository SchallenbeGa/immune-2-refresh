<?php

namespace App\Http\Controllers;

use App\Domains\Commerce\Models\Order;
use App\Domains\Publishing\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrdersController extends Controller
{
    /**
     * Display orders for a website
     */
    public function index(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $orders = $website->orders()
            ->with(['user', 'payment'])
            ->latest()
            ->paginate(20);

        return view('sites.orders.index', compact('website', 'orders'));
    }

    /**
     * Show order details
     */
    public function show(Website $website, Order $order)
    {
        if ($website->user_id !== Auth::id() || $order->website_id !== $website->id) {
            abort(403);
        }

        $order->load(['user', 'payment']);

        return view('sites.orders.show', compact('website', 'order'));
    }

    /**
     * Update order status
     */
    public function updateStatus(Request $request, Website $website, Order $order)
    {
        if ($website->user_id !== Auth::id() || $order->website_id !== $website->id) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
        ]);

        $order->update($validated);

        return back()->with('success', 'Order status updated');
    }

    /**
     * Process refund via Stripe
     */
    public function refund(Website $website, Order $order)
    {
        if ($website->user_id !== Auth::id() || $order->website_id !== $website->id) {
            abort(403);
        }

        if (! $order->payment || ! $order->payment->stripe_payment_intent_id) {
            return back()->withErrors(['refund' => 'No payment found for this order']);
        }

        try {
            $stripe = new \App\Services\StripeService($website);

            // Create refund via Stripe SDK
            \Stripe\Stripe::setApiKey($website->stripe_secret_key);
            $refund = \Stripe\Refund::create([
                'payment_intent' => $order->payment->stripe_payment_intent_id,
            ]);

            $order->payment->update(['status' => 'refunded']);
            $order->update(['status' => 'cancelled']);

            return back()->with('success', 'Refund processed successfully');
        } catch (\Exception $e) {
            return back()->withErrors(['refund' => $e->getMessage()]);
        }
    }

    /**
     * Show analytics dashboard
     */
    public function analytics(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $totalRevenue = $website->orders()
            ->whereIn('status', ['processing', 'shipped', 'delivered'])
            ->sum('total');

        $monthlyRevenue = $website->orders()
            ->whereIn('status', ['processing', 'shipped', 'delivered'])
            ->whereMonth('created_at', now()->month)
            ->sum('total');

        $recentOrders = $website->orders()
            ->with('payment')
            ->latest()
            ->limit(10)
            ->get();

        return view('sites.analytics', compact('website', 'totalRevenue', 'monthlyRevenue', 'recentOrders'));
    }
}
