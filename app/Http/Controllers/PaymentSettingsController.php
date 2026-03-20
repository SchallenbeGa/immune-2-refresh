<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Website;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PaymentSettingsController extends Controller
{
    /**
     * Show payment settings for a website
     */
    public function index(Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        return view('sites.payment-settings', compact('website'));
    }

    /**
     * Update Stripe settings
     */
    public function updateStripe(Request $request, Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'stripe_public_key' => 'nullable|string',
            'stripe_secret_key' => 'nullable|string',
            'stripe_webhook_secret' => 'nullable|string',
            'stripe_enabled' => 'boolean',
        ]);

        $website->update($validated);

        return redirect()->route('sites.payment-settings', $website)
            ->with('success', 'Stripe settings updated successfully');
    }

    /**
     * Update AliExpress settings
     */
    public function updateAliExpress(Request $request, Website $website)
    {
        if ($website->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'aliexpress_app_key' => 'nullable|string',
            'aliexpress_app_secret' => 'nullable|string',
            'aliexpress_enabled' => 'boolean',
        ]);

        $website->update($validated);

        return redirect()->route('sites.payment-settings', $website)
            ->with('success', 'AliExpress settings updated successfully');
    }
}
