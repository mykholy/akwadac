<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Models\User as AdminUser;
use Illuminate\Contracts\Auth\Authenticatable;

class MerchantPolicy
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

    public function view(Authenticatable $user, Merchant $merchant): bool
    {
        if ($user instanceof AdminUser) {
            return true;
        }

        return $user instanceof MerchantUser && $user->merchant_id === $merchant->id;
    }

    public function update(MerchantUser $user, Merchant $merchant): bool
    {
        return $user->merchant_id === $merchant->id && $user->isOwner();
    }

    public function manageUsers(MerchantUser $user, Merchant $merchant): bool
    {
        return $user->merchant_id === $merchant->id && $user->isOwner();
    }
}
