<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Audit\Models\AuditLog;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\MerchantLoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class MerchantAuthController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'status' => session('status'),
            'canResetPassword' => false,
            'demoCredentials' => config('app.env') !== 'production' ? [
                'phone' => '01000000000',
                'password' => 'Demo123!ChangeMe',
            ] : null,
        ]);
    }

    public function store(MerchantLoginRequest $request): RedirectResponse|JsonResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::guard('merchant')->user();

        // Audit Log
        AuditLog::create([
            'actor_type' => 'merchant_user',
            'actor_id' => $user->id,
            'merchant_id' => $user->merchant_id,
            'event' => 'auth.login',
            'subject_type' => 'merchant_user',
            'subject_id' => $user->id,
            'metadata' => [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ],
            'created_at' => now(),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'تم تسجيل الدخول بنجاح.',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'role' => $user->role->value,
                ],
                'merchant' => [
                    'id' => $user->merchant->id,
                    'name' => $user->merchant->name,
                    'is_demo' => $user->merchant->is_demo,
                ],
            ]);
        }

        return redirect()->intended(route('merchant.home'));
    }

    public function destroy(Request $request): RedirectResponse|JsonResponse
    {
        $user = Auth::guard('merchant')->user();

        if ($user) {
            AuditLog::create([
                'actor_type' => 'merchant_user',
                'actor_id' => $user->id,
                'merchant_id' => $user->merchant_id,
                'event' => 'auth.logout',
                'subject_type' => 'merchant_user',
                'subject_id' => $user->id,
                'metadata' => [
                    'ip' => $request->ip(),
                ],
                'created_at' => now(),
            ]);
        }

        Auth::guard('merchant')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return response()->json(['message' => 'تم تسجيل الخروج بنجاح.']);
        }

        return redirect()->route('merchant.login');
    }

    public function me(Request $request): JsonResponse
    {
        $user = Auth::guard('merchant')->user();

        if (! $user) {
            return response()->json(['authenticated' => false], 401);
        }

        $merchant = $user->merchant;
        $wallet = $merchant->wallet;

        return response()->json([
            'authenticated' => true,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'phone' => $user->phone,
                'role' => $user->role->value,
                'is_owner' => $user->isOwner(),
                'is_staff' => $user->isStaff(),
            ],
            'merchant' => [
                'id' => $merchant->id,
                'name' => $merchant->name,
                'phone' => $merchant->phone,
                'status' => $merchant->status->value,
                'is_demo' => $merchant->is_demo,
            ],
            'wallet' => $wallet ? [
                'available_balance' => $wallet->available_balance,
                'reserved_balance' => $wallet->reserved_balance,
                'currency' => $wallet->currency,
            ] : null,
        ]);
    }
}
