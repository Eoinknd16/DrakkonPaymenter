<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PanelAccountController extends Controller
{
    private const PANEL_HOST = 'https://panel.drakkon-hosting.com';
    private const PANEL_API_KEY = 'ptla_8s0IwaB9nBPwI5nMrsKbTy1D3tQvHleLc6DhY51oZil';

    /**
     * Returns the customer's game panel login (username + password),
     * generating and setting a real password on their auto-created
     * Pterodactyl account the first time this is called if they don't
     * have one stored yet.
     */
    public function credentials(): JsonResponse
    {
        $user = Auth::user();

        if ($user->drakkon_panel_password) {
            $panelUser = $this->findPterodactylUser($user->email);

            return response()->json([
                'has_account' => (bool) $panelUser,
                'username' => $panelUser['username'] ?? null,
                'password' => Crypt::decryptString($user->drakkon_panel_password),
            ]);
        }

        $panelUser = $this->findPterodactylUser($user->email);

        if (! $panelUser) {
            return response()->json(['has_account' => false]);
        }

        $newPassword = Str::random(16);

        $response = Http::withToken(self::PANEL_API_KEY)
            ->patch(self::PANEL_HOST . '/api/application/users/' . $panelUser['id'], [
                'email' => $panelUser['email'],
                'username' => $panelUser['username'],
                'first_name' => $panelUser['first_name'],
                'last_name' => $panelUser['last_name'],
                'password' => $newPassword,
            ]);

        if (! $response->successful()) {
            return response()->json(['error' => 'Could not set up your panel account.'], 500);
        }

        $user->drakkon_panel_password = Crypt::encryptString($newPassword);
        $user->save();

        return response()->json([
            'has_account' => true,
            'username' => $panelUser['username'],
            'password' => $newPassword,
        ]);
    }

    private function findPterodactylUser(string $email): ?array
    {
        $response = Http::withToken(self::PANEL_API_KEY)
            ->get(self::PANEL_HOST . '/api/application/users');

        if (! $response->successful()) {
            return null;
        }

        foreach ($response->json('data', []) as $entry) {
            if (($entry['attributes']['email'] ?? null) === $email) {
                return $entry['attributes'];
            }
        }

        return null;
    }
}
