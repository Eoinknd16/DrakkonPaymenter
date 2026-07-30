<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use App\Models\NotificationTemplate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    private function notifications()
    {
        $userPreferences = Auth::user()->notificationsPreferences;

        return NotificationTemplate::where('enabled', true)
            ->where(function ($query) {
                $query->where('mail_enabled', '!=', 'force')
                    ->orWhere('in_app_enabled', '!=', 'force');
            })
            ->whereNotIn('key', [
                'email_verification',
                'password_reset',
                'new_login_detected',
            ])
            ->get()
            ->map(function ($notification) use ($userPreferences) {
                return [
                    'id' => $notification->id,
                    'key' => $notification->key,
                    'name' => $notification->edit_preference_message,
                    'mail_controllable' => $notification->isEmailUserControllable(),
                    'in_app_controllable' => $notification->isInAppUserControllable(),
                    'mail_enabled' => $notification->isEnabledForPreference($userPreferences->firstWhere('notification_template_id', $notification->id), 'mail'),
                    'in_app_enabled' => $notification->isEnabledForPreference($userPreferences->firstWhere('notification_template_id', $notification->id), 'app'),
                ];
            });
    }

    public function index(): JsonResponse
    {
        return response()->json(['notifications' => $this->notifications()]);
    }

    public function save(Request $request): JsonResponse
    {
        $preferences = $request->input('preferences', []);

        foreach ($this->notifications() as $notification) {
            if (! ($notification['mail_controllable'] || $notification['in_app_controllable'])) {
                continue;
            }

            $incoming = $preferences[$notification['key']] ?? null;
            if (! $incoming) {
                continue;
            }

            Auth::user()->notificationsPreferences()->updateOrCreate(
                ['notification_template_id' => $notification['id']],
                [
                    'mail_enabled' => (bool) ($incoming['mail_enabled'] ?? false),
                    'in_app_enabled' => (bool) ($incoming['in_app_enabled'] ?? false),
                ]
            );
        }

        return response()->json(['success' => true]);
    }
}
