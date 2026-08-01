<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class PowerController extends Controller
{
    private const PANEL_HOST = 'https://panel.drakkon-hosting.com';
    private const PANEL_API_KEY = 'ptla_8s0IwaB9nBPwI5nMrsKbTy1D3tQvHleLc6DhY51oZil';

    private function ownedService(int $serviceId): ?Service
    {
        return Service::where('id', $serviceId)
            ->where('user_id', Auth::id())
            ->first();
    }

    public function status(int $serviceId): JsonResponse
    {
        if (! $this->ownedService($serviceId)) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $output = shell_exec('sudo /home/ubuntu/drakkon-server-status.sh ' . escapeshellarg((string) $serviceId));

        return response()->json(['status' => trim($output ?? 'unknown')]);
    }

    public function start(int $serviceId): JsonResponse
    {
        $service = $this->ownedService($serviceId);

        if (! $service) {
            return response()->json(['error' => 'Not found'], 404);
        }

        exec('sudo /home/ubuntu/drakkon-server-start.sh ' . escapeshellarg((string) $serviceId) . ' 2>&1', $output, $exitCode);

        return response()->json(['success' => $exitCode === 0]);
    }

    public function stop(int $serviceId): JsonResponse
    {
        $service = $this->ownedService($serviceId);

        if (! $service) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $pterodactylId = null;

        $response = Http::withToken(self::PANEL_API_KEY)
            ->get(self::PANEL_HOST . '/api/application/servers/external/' . $serviceId);

        if ($response->successful()) {
            $pterodactylId = $response->json('attributes.id');
        }

        if (! $pterodactylId) {
            return response()->json(['error' => 'Could not locate server on the panel.'], 500);
        }

        $suspendResponse = Http::withToken(self::PANEL_API_KEY)
            ->post(self::PANEL_HOST . '/api/application/servers/' . $pterodactylId . '/suspend');

        if (! $suspendResponse->successful()) {
            return response()->json(['error' => 'Failed to stop server.'], 500);
        }

        // Give it a moment then unsuspend, so it's not left "suspended"
        // (which would block the customer from starting it again).
        sleep(3);

        Http::withToken(self::PANEL_API_KEY)
            ->post(self::PANEL_HOST . '/api/application/servers/' . $pterodactylId . '/unsuspend');

        return response()->json(['success' => true]);
    }
}
