<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureMerchantActive
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('merchant');

        if (! $guard->check()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'غير مصرح لك، يرجى تسجيل الدخول أولاً.',
                ], 401);
            }

            return redirect()->guest(route('merchant.login'));
        }

        $user = $guard->user();
        $merchant = $user?->merchant;

        if (! $merchant || ! $merchant->isActive()) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'حساب التاجر موقوف حالياً، يرجى التواصل مع الإدارة.',
                ], 403);
            }

            return redirect()->route('merchant.login')->withErrors([
                'phone' => 'حساب التاجر موقوف حالياً، يرجى التواصل مع الإدارة.',
            ]);
        }

        return $next($request);
    }
}
