<?php

namespace App\Http\Controllers;

use App\Domains\Publishing\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class CartController extends Controller
{
    private function getCartKey($websiteId)
    {
        return "cart_{$websiteId}";
    }

    public function add(Request $request, $websiteId)
    {
        $request->validate([
            'article_id' => 'required|exists:articles,id',
            'quantity' => 'integer|min:1',
        ]);

        $key = $this->getCartKey($websiteId);
        $cart = Session::get($key, []);

        $articleId = $request->input('article_id');
        $quantity = $request->input('quantity', 1);

        if (isset($cart[$articleId])) {
            $cart[$articleId]['quantity'] += $quantity;
        } else {
            $product = Article::find($articleId);
            $cart[$articleId] = [
                'id' => $product->id,
                'name' => $product->translation()->title ?? 'Product',
                'price' => $product->price ?? 0,
                'quantity' => $quantity,
            ];
        }

        Session::put($key, $cart);

        return response()->json([
            'success' => true,
            'message' => 'Item added to cart',
            'count' => count($cart),
            'cart' => $cart,
        ]);
    }

    public function index($websiteId)
    {
        $key = $this->getCartKey($websiteId);
        $cart = Session::get($key, []);

        // If request expects JSON, return API response
        if (request()->wantsJson()) {
            return response()->json($cart);
        }

        $website = \App\Domains\Publishing\Models\Website::findOrFail($websiteId);
        $total = array_reduce($cart, function ($carry, $item) {
            return $carry + ($item['price'] * $item['quantity']);
        }, 0);

        return view('websites.cart', compact('website', 'cart', 'total'));
    }

    public function seed($websiteId)
    {
        $key = $this->getCartKey($websiteId);
        $cart = [
            '101' => ['id' => 101, 'name' => 'Premium Watch', 'price' => 129.00, 'quantity' => 1],
            '102' => ['id' => 102, 'name' => 'Leather Strap', 'price' => 45.50, 'quantity' => 2],
        ];
        Session::put($key, $cart);

        return redirect()->route('public.site.cart', $websiteId);
    }
}
