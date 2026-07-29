<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class MyStatusController extends Controller
{
    /**
     * Returns the logged-in customer's own active services (with live
     * Pterodactyl online/offline state where available) and recent
     * invoices. Requires an authenticated web session, this is called
     * cross-origin from the Drakkon storefront with credentials included.
     */
    public function show(): JsonResponse
    {
        $user = Auth::user();

        $services = $user->services()
            ->where('status', 'active')
            ->get()
            ->map(function ($service) {
                return [
                    'id' => $service->id,
                    'label' => $service->label,
                    'has_server' => (bool) $service->pterodactyl_id,
                    'online' => ($service->pterodactyl_id && isset($service->pterodactyl_data['is_online']))
                        ? (bool) $service->pterodactyl_data['is_online']
                        : null,
                ];
            });

        $invoices = $user->invoices()
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($invoice) {
                return [
                    'id' => $invoice->id,
                    'number' => $invoice->number,
                    'status' => $invoice->status,
                    'total' => (string) $invoice->formattedTotal,
                    'created_at' => $invoice->created_at->format('M d, Y'),
                ];
            });

        return response()->json([
            'user' => [
                'first_name' => $user->first_name,
                'email' => $user->email,
            ],
            'services' => $services,
            'invoices' => $invoices,
            'active_service_count' => $services->count(),
            'unpaid_invoice_count' => $user->invoices()->where('status', 'pending')->count(),
        ]);
    }
}
