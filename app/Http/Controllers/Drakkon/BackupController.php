<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BackupController extends Controller
{
    /**
     * Lists the authenticated user's own active services, for the
     * "which server do you want to restore this onto" picker.
     */
    public function myServices(): JsonResponse
    {
        $services = Auth::user()->services()
            ->where('status', 'active')
            ->get()
            ->map(fn ($s) => ['id' => $s->id, 'label' => $s->label]);

        return response()->json(['services' => $services]);
    }

    /**
     * Accepts an uploaded Palworld save archive and restores it onto one
     * of the authenticated user's own active services. Ownership of the
     * target service is strictly verified before anything touches disk.
     */
    public function uploadRestore(Request $request): JsonResponse
    {
        $request->validate([
            'service_id' => 'required|integer',
            'save_file' => 'required|file|max:512000', // 500MB max
        ]);

        $serviceId = (int) $request->input('service_id');

        $service = Service::where('id', $serviceId)
            ->where('user_id', Auth::id())
            ->first();

        if (! $service) {
            return response()->json(['error' => 'You do not own this service.'], 403);
        }

        $file = $request->file('save_file');
        $originalName = $file->getClientOriginalName();

        if (! str_ends_with(strtolower($originalName), '.tar.gz') && ! str_ends_with(strtolower($originalName), '.tgz')) {
            return response()->json(['error' => 'Please upload a .tar.gz archive of your save data.'], 422);
        }

        $storedPath = $file->store('drakkon-uploads');
        $fullPath = storage_path('app/' . $storedPath);

        $escapedServiceId = escapeshellarg((string) $serviceId);
        $escapedPath = escapeshellarg($fullPath);

        $output = [];
        $exitCode = 0;
        exec("sudo /home/ubuntu/drakkon-restore-palworld.sh {$escapedServiceId} {$escapedPath} 2>&1", $output, $exitCode);

        @unlink($fullPath);

        if ($exitCode !== 0) {
            return response()->json([
                'error' => 'Restore failed. Please contact support.',
                'debug' => implode("\n", $output),
            ], 500);
        }

        return response()->json(['success' => true, 'log' => implode("\n", $output)]);
    }
}
