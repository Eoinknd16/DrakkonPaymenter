<?php

namespace App\Http\Controllers\Drakkon;

use App\Helpers\ExtensionHelper;
use App\Http\Controllers\Controller;
use App\Models\Gateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class PaymentMethodController extends Controller
{
    public function index(): JsonResponse
    {
        $user = Auth::user();

        $agreements = $user->billingAgreements()->latest()->get()->map(function ($a) {
            return [
                'id' => $a->ulid,
                'name' => $a->name,
                'type' => $a->type,
                'expiry' => $a->expiry,
                'gateway_name' => $a->gateway?->name,
            ];
        });

        $transactions = $user->transactions()->with(['invoice', 'gateway'])->latest()->limit(20)->get()->map(function ($t) {
            return [
                'id' => $t->id,
                'amount' => (string) $t->formattedAmount,
                'gateway_name' => $t->gateway?->name,
                'status' => (string) $t->status,
                'created_at' => $t->created_at->format('d M Y H:i'),
                'invoice_id' => $t->invoice?->id,
            ];
        });

        return response()->json(['agreements' => $agreements, 'transactions' => $transactions]);
    }

    public function setupIntent(): JsonResponse
    {
        $gateway = Gateway::where('extension', 'like', '%Stripe%')->first();

        if (! $gateway) {
            return response()->json(['error' => 'no_gateway'], 500);
        }

        $view = ExtensionHelper::createBillingAgreement(Auth::user(), $gateway);
        $data = $view->getData();

        return response()->json([
            'client_secret' => $data['intent']->client_secret,
            'publishable_key' => $data['stripePublishableKey'],
        ]);
    }

    public function remove(string $ulid): JsonResponse
    {
        $agreement = Auth::user()->billingAgreements()->where('ulid', $ulid)->first();

        if (! $agreement) {
            return response()->json(['error' => 'not_found'], 404);
        }

        $succeeded = ExtensionHelper::cancelBillingAgreement($agreement);

        if ($succeeded) {
            $agreement->delete();
            return response()->json(['success' => true]);
        }

        return response()->json(['error' => 'Failed to remove payment method'], 500);
    }
}
