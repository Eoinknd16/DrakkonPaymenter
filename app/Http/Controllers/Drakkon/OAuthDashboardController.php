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

$services = $user->services()->where('status', 'active')->get()->map(function ($service) {
            $panelUrl = null;
            try {
                $actions = \App\Helpers\ExtensionHelper::getActions($service);
                foreach ($actions as $action) {
                    if (($action['type'] ?? null) === 'button' && isset($action['url'])) {
                        $panelUrl = $action['url'];
                        break;
                    }
                }
            } catch (\Exception $e) {
                // No linked server yet, or Panel unreachable.
            }

	$connectAddress = null;
            try {
                $detailsResponse = \Illuminate\Support\Facades\Http::withToken('ptla_8s0IwaB9nBPwI5nMrsKbTy1D3tQvHleLc6DhY51oZil')
                    ->get('https://panel.drakkon-hosting.com/api/application/servers/external/' . $service->id . '?include=allocations');

                if ($detailsResponse->successful()) {
                    $allocation = $detailsResponse->json('attributes.relationships.allocations.data.0.attributes');
                    if ($allocation) {
                        $ip = $allocation['alias'] ?: $allocation['ip'];
                        $connectAddress = $ip . ':' . $allocation['port'];
                    }
                }
            } catch (\Exception $e) {
                // Leave connectAddress null if this fails.
            }

            return [
                'id' => $service->id,
                'label' => $service->label,
                'has_server' => $panelUrl !== null,
                'panel_url' => $panelUrl,
                'connect_address' => $connectAddress,
            ];



        });
        $invoices = $user->invoices()
            ->orderBy('created_at', 'desc')
            ->limit(50)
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
