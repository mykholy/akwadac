<?php

namespace App\Domain\Merchants\Enums;

enum MerchantUserRole: string
{
    case OWNER = 'owner';
    case STAFF = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::OWNER => 'مالك المتجر',
            self::STAFF => 'موظف',
        };
    }
}
