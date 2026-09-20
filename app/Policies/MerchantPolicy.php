<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;

class MerchantPolicy
{
    public function view(MerchantUser $user, Merchant $merchant): bool
    {
        return $user->merchant_id === $merchant->id;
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
