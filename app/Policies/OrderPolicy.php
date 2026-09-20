<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Models\Order;
use App\Models\User as AdminUser;
use Illuminate\Contracts\Auth\Authenticatable;

class OrderPolicy
{
    public function before(Authenticatable $user, string $ability): ?bool
    {
        if ($user instanceof AdminUser) {
            return true;
        }

        return null;
    }

    public function viewAny(Authenticatable $user): bool
    {
        return $user instanceof AdminUser;
    }

    public function view(Authenticatable $user, Order $order): bool
    {
        if ($user instanceof AdminUser) {
            return true;
        }

        return $user instanceof MerchantUser && $user->merchant_id === $order->merchant_id;
    }

    public function create(MerchantUser $user): bool
    {
        return $user->merchant->isActive();
    }

    public function reveal(MerchantUser $user, Order $order): bool
    {
        return $user->merchant_id === $order->merchant_id && $order->isSuccess();
    }

    public function reReveal(MerchantUser $user, Order $order): bool
    {
        if ($user->merchant_id !== $order->merchant_id || ! $order->isSuccess()) {
            return false;
        }

        // Owners can always re-reveal; staff requires explicit authorization/PIN check in service
        return $user->isOwner();
    }
}
