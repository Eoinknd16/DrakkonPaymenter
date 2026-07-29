<?php

namespace App\Http\Controllers\Drakkon;

use App\Classes\Cart;
use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuickAddController extends Controller
{
    /**
     * Native "buy now" for simple products: exactly one plan, no config
     * options to fill in. Mirrors Checkout::mount()'s auto-checkout path.
     * Anything more complex (multiple plans, real config options) reports
     * back so the frontend can fall back to Paymenter's own selection page.
     */
    public function add(Request $request): JsonResponse
    {
        $categorySlug = $request->input('category');
        $productSlug = $request->input('product');

        $product = Product::whereHas('category', fn ($q) => $q->where('slug', $categorySlug))
            ->where('slug', $productSlug)
            ->firstOrFail();

        if ($product->stock === 0 || !$product->price()->available) {
            return response()->json(['error' => 'unavailable'], 422);
        }

        if ($product->plans->count() !== 1 || $product->configOptions->count() > 0) {
            return response()->json(['needs_selection' => true]);
        }

        $plan = $product->plans->first();

        Cart::add($product, $plan, collect([]), []);

        return response()->json(['added' => true]);
    }
}
