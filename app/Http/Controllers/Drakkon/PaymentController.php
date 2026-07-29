<?php

namespace App\Http\Controllers\Drakkon;

use App\Helpers\ExtensionHelper;
use App\Http\Controllers\Controller;
use App\Models\Gateway;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PaymentController extends Controller
{
    /**
     * Creates a real Stripe PaymentIntent for an invoice, using Paymenter's
     * own already-configured Stripe gateway, exactly the same call its own
     * invoice page makes. Returns the pieces a native Stripe Elements form
     * needs, instead of Paymenter's rendered HTML.
     */
    public function intent(Invoice $invoice): JsonResponse
    {
        if ($invoice->user_id !== Auth::id()) {
            abort(403);
        }

        if ($invoice->status !== 'pending') {
            return response()->json(['error' => 'not_payable'], 422);
        }

        $gateway = Gateway::where('extension', 'like', '%Stripe%')->first();

        if (! $gateway) {
            return response()->json(['error' => 'no_gateway'], 500);
        }

        $view = ExtensionHelper::pay($gateway, $invoice);
        $data = $view->getData();

        return response()->json([
            'client_secret' => $data['intent']->client_secret,
            'publishable_key' => $data['stripePublishableKey'],
            'amount' => (string) $invoice->remaining,
            'currency' => $invoice->currency_code,
        ]);
    }
}
