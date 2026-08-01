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

        $pterodactylId = $this->pterodactylId($serviceId);

        if ($pterodactylId) {
            // Unsuspend first, in case it's currently suspended from a
            // prior stop, otherwise Wings will keep fighting our start.
            Http::withToken(self::PANEL_API_KEY)
                ->post(self::PANEL_HOST . '/api/application/servers/' . $pterodactylId . '/unsuspend');

            sleep(2);
        }

        exec('sudo /home/ubuntu/drakkon-server-start.sh ' . escapeshellarg((string) $serviceId) . ' 2>&1', $output, $exitCode);

        return response()->json(['success' => $exitCode === 0]);
    }



	private function pterodactylId(int $serviceId): ?int
    {
        $response = Http::withToken(self::PANEL_API_KEY)
            ->get(self::PANEL_HOST . '/api/application/servers/external/' . $serviceId);

        return $response->successful() ? $response->json('attributes.id') : null;
    }

    public function stop(int $serviceId): JsonResponse
    {
        $service = $this->ownedService($serviceId);

        if (! $service) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $pterodactylId = $this->pterodactylId($serviceId);

        if (! $pterodactylId) {
            return response()->json(['error' => 'Could not locate server on the panel.'], 500);
        }

        // Suspend and leave it suspended, Wings can take a while (we've
        // observed up to ~50 seconds) to actually process the stop.
        // Start() is responsible for unsuspending again.
        $suspendResponse = Http::withToken(self::PANEL_API_KEY)
            ->post(self::PANEL_HOST . '/api/application/servers/' . $pterodactylId . '/suspend');

        return response()->json(['success' => $suspendResponse->successful()]);
    }

}
