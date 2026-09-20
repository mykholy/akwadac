<?php

namespace App\Domain\Merchants\Enums;

enum MerchantStatus: string
{
    case ACTIVE = 'active';
    case SUSPENDED = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'نشط',
            self::SUSPENDED => 'موقوف',
        };
    }
}
