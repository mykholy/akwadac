<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user('merchant');
        $merchant = $user?->merchant;
        $wallet = $merchant?->wallet;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'role' => $user->role->value,
                    'is_owner' => $user->isOwner(),
                    'is_staff' => $user->isStaff(),
                ] : null,
                'merchant' => $merchant ? [
                    'id' => $merchant->id,
                    'name' => $merchant->name,
                    'phone' => $merchant->phone,
                    'status' => $merchant->status->value,
                    'is_active' => $merchant->isActive(),
                    'is_demo' => $merchant->is_demo,
                ] : null,
                'wallet' => $wallet ? [
                    'available_balance' => $wallet->available_balance,
                    'reserved_balance' => $wallet->reserved_balance,
                    'currency' => $wallet->currency,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'warning' => fn () => $request->session()->get('warning'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }
}
