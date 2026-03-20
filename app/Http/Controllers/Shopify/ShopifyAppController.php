<?php

namespace App\Http\Controllers\Shopify;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Domains\Platform\Models\SessionRecording;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ShopifyAppController extends Controller
{
    /**
     * Main entry point for Shopify embedded app
     * Automatically logs in the merchant based on shop domain
     */
    public function index(Request $request)
    {
        // Try to get shop domain from multiple sources
        $shop = $request->query('shop')
            ?? $request->input('shop')
            ?? $request->header('X-Shop-Domain');

        // If accessing from within Shopify embedded app, extract from host parameter
        if (!$shop && $request->has('host')) {
            $host = base64_decode($request->query('host'));
            // Host format: shop-domain.myshopify.com/admin
            if (str_contains($host, '.myshopify.com')) {
                $parts = explode('/', $host);
                $shop = $parts[0];
            }
        }

        // If still no shop, check session (for returning visits)
        if (!$shop && session('shop_domain')) {
            $shop = session('shop_domain');
        }

        // Debugging: log what we received
        \Log::info('Shopify app access attempt', [
            'query_params' => $request->query(),
            'input' => $request->input(),
            'has_host' => $request->has('host'),
            'host_decoded' => $request->has('host') ? base64_decode($request->query('host')) : null,
            'shop_found' => $shop,
            'url' => $request->fullUrl(),
        ]);

        if (!$shop) {
            // Return an HTML page with instructions instead of JSON for better UX
            return response()->view('errors.shopify-auth', [
                'params' => $request->query(),
                'url' => $request->fullUrl(),
            ], 400);
        }

        // Store shop in session for future requests
        session(['shop_domain' => $shop]);

        // Find or create client for this shop
        $client = Client::firstOrCreate(
            ['shop_domain' => $shop],
            [
                'email' => $shop,
                'name' => $this->extractStoreName($shop),
                'password' => Hash::make(Str::random(32)),
            ]
        );

        // Auto-login the client
        Auth::guard('client')->login($client);

        // Regenerate session to ensure it's fresh
        $request->session()->regenerate();

        \Log::info('Shopify app login successful', [
            'shop' => $shop,
            'client_id' => $client->id,
        ]);

        // IMPORTANT: Return dashboard view DIRECTLY instead of redirecting
        // Redirecting loses session in iframe context
        $recordings = SessionRecording::where('shop_domain', $shop)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('client.dashboard', compact('recordings', 'client'));
    }

    /**
     * Extract a friendly store name from shop domain
     */
    private function extractStoreName(string $shop): string
    {
        // Remove .myshopify.com and convert to title case
        $name = str_replace('.myshopify.com', '', $shop);
        return Str::title(str_replace(['-', '_'], ' ', $name));
    }
}
