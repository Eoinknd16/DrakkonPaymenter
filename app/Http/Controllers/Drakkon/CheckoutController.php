<?php

namespace App\Http\Controllers\Drakkon;

use App\Classes\Cart as ClassesCart;
use App\Classes\Price;
use App\Exceptions\DisplayException;
use App\Http\Controllers\Controller;
use App\Jobs\Server\CreateJob;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Product;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckoutController extends Controller
{
    /**
     * Native equivalent of the Cart Livewire component's checkout()
     * method: same validation, same stock locking, same order/invoice/
     * service creation inside the same DB transaction. Only difference
     * is this returns JSON pointing at either a free service or an
     * invoice to pay, instead of doing a Livewire redirect.
     */
    public function checkout(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json(['error' => 'not_logged_in'], 401);
        }

        if (ClassesCart::items()->count() === 0) {
            return response()->json(['error' => 'empty_cart'], 422);
        }

        if (config('settings.mail_must_verify') && ! Auth::user()->hasVerifiedEmail()) {
            return response()->json(['error' => 'must_verify_email'], 422);
        }

        if (config('settings.tos') && ! $request->boolean('tos')) {
            return response()->json(['error' => 'tos_required'], 422);
        }

        $coupon = ClassesCart::get()->coupon;

        $total = new Price([
            'price' => ClassesCart::items()->sum(fn ($item) => $item->price->total * $item->quantity),
            'currency' => ClassesCart::get()->currency,
        ]);

        DB::beginTransaction();

        try {
            $cart = ClassesCart::get();
            $user = User::where('id', Auth::id())->lockForUpdate()->first();

            if ($cart->coupon && ! ClassesCart::validateAndRefreshCoupon()) {
                DB::rollBack();
                return response()->json(['error' => 'coupon_invalid'], 422);
            }

            foreach ($cart->items as $item) {
                $product = Product::where('id', $item->product->id)->lockForUpdate()->first();

                if ($product->per_user_limit > 0) {
                    $existingServiceCount = $user->services()->where('product_id', $product->id)->count();
                    $cartQuantityForProduct = $cart->items->filter(fn ($it) => $it->product->id == $product->id)->sum(fn ($it) => $it->quantity);

                    if ($existingServiceCount >= $product->per_user_limit || ($cartQuantityForProduct + $existingServiceCount) > $product->per_user_limit) {
                        throw new DisplayException(__('product.user_limit', ['product' => $product->name]));
                    }
                }
                if ($product->stock !== null) {
                    if ($product->stock < $item->quantity) {
                        throw new DisplayException(__('product.out_of_stock', ['product' => $product->name]));
                    }
                    $product->stock -= $item->quantity;
                    $product->save();
                }
            }

            $order = new Order([
                'user_id' => $user->id,
                'currency_code' => $cart->currency_code,
            ]);
            $order->save();

            $invoice = null;
            if ($total->price > 0) {
                $invoice = new Invoice([
                    'user_id' => $user->id,
                    'due_at' => now()->addDays(7),
                    'currency_code' => $cart->currency_code,
                ]);
                $invoice->save();
            }

            foreach ($cart->items as $item) {
                if (is_object($coupon) && ($coupon->recurring === null || (int) $coupon->recurring == 1)) {
                    $price = $item->price->original_price;
                } else {
                    $price = $item->price->price;
                }

                $service = $order->services()->create([
                    'user_id' => $user->id,
                    'currency_code' => $cart->currency_code,
                    'product_id' => $item->product->id,
                    'plan_id' => $item->plan->id,
                    'price' => $price,
                    'quantity' => $item->quantity,
                    'coupon_id' => $cart->coupon_id,
                ]);

                foreach ($item->checkout_config as $key => $value) {
                    $service->properties()->updateOrCreate(['key' => $key], ['value' => $value]);
                }

                foreach ($item->config_options as $configOption) {
                    $configOption = (object) $configOption;
                    if (in_array($configOption->option_type, ['text', 'number'])) {
                        if (! isset($configOption->value)) {
                            continue;
                        }
                        $service->properties()->updateOrCreate([
                            'key' => $configOption->option_env_variable ? $configOption->option_env_variable : $configOption->option_name,
                        ], [
                            'name' => $configOption->option_name,
                            'value' => $configOption->value,
                        ]);

                        continue;
                    }
                    if (! isset($configOption->value) || $configOption->value === null) {
                        continue;
                    }

                    $service->configs()->create([
                        'config_option_id' => $configOption->option_id,
                        'config_value_id' => $configOption->value,
                    ]);
                }

                if ($item->price->total > 0) {
                    $invoice->items()->create([
                        'reference_id' => $service->id,
                        'reference_type' => Service::class,
                        'price' => $item->price->total,
                        'quantity' => $item->quantity,
                        'description' => $service->description,
                    ]);
                } else {
                    if ($service->product->server) {
                        CreateJob::dispatch($service);
                    }
                    $service->status = Service::STATUS_ACTIVE;
                    $service->expires_at = $service->calculateNextDueDate();
                    $service->save();
                }
            }

            DB::commit();
            ClassesCart::clear();

            if ($total->price == 0) {
                return response()->json([
                    'free' => true,
                    'service_count' => $order->services->count(),
                    'service_id' => $order->services->count() === 1 ? $order->services->first()->id : null,
                ]);
            }

            return response()->json([
                'invoice_id' => $invoice->id,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            if ($e instanceof DisplayException) {
                return response()->json(['error' => $e->getMessage()], 422);
            }
            report($e);
            return response()->json(['error' => 'An error occurred while processing your order. Please try again later.'], 500);
        }
    }

/**
     * Cancels a pending invoice the user decided not to pay: restores any
     * stock that was reserved, marks the associated services and the
     * invoice itself as cancelled. Only ever touches invoices that are
     * still pending and belong to the requesting user.
     */
    public function cancel(Request $request, Invoice $invoice): JsonResponse
    {
        if ($invoice->user_id !== Auth::id()) {
            abort(403);
        }

        if ($invoice->status !== Invoice::STATUS_PENDING) {
            return response()->json(['error' => 'not_cancellable'], 422);
        }

        DB::beginTransaction();

        try {
            foreach ($invoice->items as $item) {
                if ($item->reference_type !== Service::class) {
                    continue;
                }

                $service = Service::find($item->reference_id);
                if (! $service) {
                    continue;
                }

                if ($service->product && $service->product->stock !== null) {
                    $service->product->increment('stock', $service->quantity);
                }

                $service->status = Service::STATUS_CANCELLED;
                $service->save();
            }

            $invoice->status = Invoice::STATUS_CANCELLED;
            $invoice->save();

            DB::commit();

            return response()->json(['cancelled' => true]);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);
            return response()->json(['error' => 'Could not cancel this invoice. Please try again.'], 500);
        }
    }

}
