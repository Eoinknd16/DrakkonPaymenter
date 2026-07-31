<?php

namespace App\Http\Controllers\Drakkon;

use App\Http\Controllers\Controller;
use App\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use RobThree\Auth\Providers\Qr\EndroidQrCodeProvider;
use RobThree\Auth\TwoFactorAuth;

class SecurityController extends Controller
{
    public function index(): JsonResponse
    {
        $user = Auth::user();

        $sessions = $user->sessions()->get()->map(function ($s) {
            return [
                'id' => $s->ulid,
                'ip_address' => $s->ip_address,
                'device' => $s->formatted_device,
                'last_activity' => $s->last_activity->diffForHumans(),
                'is_current' => $s->is_current_device,
            ];
        });

        return response()->json([
            'two_factor_enabled' => (bool) $user->tfa_secret,
            'sessions' => $sessions,
        ]);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()->first()], 422);
        }

        if (! Hash::check($request->input('current_password'), Auth::user()->password)) {
            return response()->json(['error' => 'Current password is incorrect.'], 422);
        }

        Auth::user()->update(['password' => Hash::make($request->input('password'))]);
        Auth::user()->sessions()->where('ulid', '!=', Session::get('user_session'))->delete();

        return response()->json(['success' => true]);
    }

    public function startTwoFactor(): JsonResponse
    {
        $tfa = new TwoFactorAuth(new EndroidQrCodeProvider, config('app.name'));
        $secret = $tfa->createSecret();

        session(['drakkon_2fa_secret' => $secret]);

        return response()->json([
            'secret' => $secret,
            'image' => $tfa->getQRCodeImageAsDataUri(Auth::user()->email, $secret),
        ]);
    }

    public function confirmTwoFactor(Request $request): JsonResponse
    {
        $secret = session('drakkon_2fa_secret');

        if (! $secret) {
            return response()->json(['error' => 'Session expired, please try again.'], 422);
        }

        $tfa = new TwoFactorAuth(new EndroidQrCodeProvider, config('app.name'));

        if (! $tfa->verifyCode($secret, $request->input('code'))) {
            return response()->json(['error' => 'Incorrect code, please try again.'], 422);
        }

        Auth::user()->update(['tfa_secret' => $secret]);
        Auth::user()->sessions()->where('ulid', '!=', Session::get('user_session'))->delete();
        session()->forget('drakkon_2fa_secret');

        return response()->json(['success' => true]);
    }

    public function disableTwoFactor(): JsonResponse
    {
        Auth::user()->update(['tfa_secret' => null]);

        return response()->json(['success' => true]);
    }


    public function logout(): JsonResponse
    {
        if (session()->has('user_session')) {
            $token = \App\Models\UserSession::firstWhere('ulid', session('user_session'));
            if ($token) {
                $token->delete();
            }
        }
        session()->invalidate();
        session()->regenerateToken();
        cookie()->queue(cookie()->forget('paymenter_remember'));
        Auth::logout();

        return response()->json(['success' => true]);
    }




    public function logoutSession(Request $request, string $sessionId): JsonResponse
    {
        $session = UserSession::where('ulid', $sessionId)->first();

        if (! $session || $session->user_id !== Auth::id()) {
            return response()->json(['error' => 'Not found'], 404);
        }

        $session->delete();

        return response()->json(['success' => true]);
    }
}
