<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class OAuthDashboardController extends Controller
{
    /**
     * Passport-protected version of the customer dashboard data, gated by
     * the 'services' and 'invoices' OAuth scopes. Called with a Bearer
     * token obtained through the real OAuth login flow, not a session
     * cookie.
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
