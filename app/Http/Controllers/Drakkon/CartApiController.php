<?php

namespace App\Http\Controllers\Drakkon;

use App\Classes\Cart;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CartApiController extends Controller
{
    use \App\Traits\Drakkon\ParsesProductSpecs;
    private function cartPayload(): array
    {
        $items = Cart::items()->map(function ($item) {
            return [
                'id' => $item->id,
                'name' => $item->product->name,
                'quantity' => $item->quantity,
                'allow_quantity' => $item->product->allow_quantity,
                'price_each' => (string) $item->price,
                'price_total' => (string) $item->price->format($item->price->total * $item->quantity),
                'options' => collect($item->config_options)->map(fn ($o) => [
                    'name' => $o['option_name'],
                    'value' => $o['value_name'],
                ]),
		'category_slug' => $item->product->category->slug,
                'product_slug' => $item->product->slug,
                'specs' => $this->parseSpecs($item->product->description),
                'infra' => $item->product->infraType?->name,
            ];		
        })->values();

	$total = new \App\Classes\Price([
            'price' => Cart::items()->sum(fn ($item) => $item->price->total * $item->quantity),
            'currency' => Cart::get()->currency,
        ]);
        $coupon = Cart::get()->coupon;
        return [
            'items' => $items,
            'subtotal' => (string) $total->format($total->subtotal),
            'tax' => $total->tax > 0 ? (string) $total->format($total->tax) : null,
            'tax_name' => $total->tax > 0 ? \App\Classes\Settings::tax()->name : null,
            'tax_rate' => $total->tax > 0 ? \App\Classes\Settings::tax()->rate : null,
            'total' => (string) $total->format($total->total),
            'coupon' => $coupon ? $coupon->code : null,
            'tos_url' => config('settings.tos'),
        ];
    }

    public function index(): JsonResponse
    {
        return response()->json($this->cartPayload());
    }

    public function removeItem(Request $request): JsonResponse
    {
        Cart::remove($request->input('index'));
        return response()->json($this->cartPayload());
    }

    public function updateQuantity(Request $request): JsonResponse
    {
        Cart::updateQuantity($request->input('index'), (int) $request->input('quantity'));
        return response()->json($this->cartPayload());
    }

    public function applyCoupon(Request $request): JsonResponse
    {
        try {
            Cart::applyCoupon($request->input('code'));
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
        return response()->json($this->cartPayload());
    }

    public function removeCoupon(): JsonResponse
    {
        Cart::removeCoupon();
        return response()->json($this->cartPayload());
    }
}
