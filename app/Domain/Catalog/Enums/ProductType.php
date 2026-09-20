<?php

namespace App\Domain\Catalog\Enums;

enum ProductType: string
{
    case VOUCHER = 'voucher';
    case DIRECT_TOPUP = 'direct_topup';

    public function label(): string
    {
        return match ($this) {
            self::VOUCHER => 'كود رقمي / بطاقة',
            self::DIRECT_TOPUP => 'شحن مباشر / ألعاب',
        };
    }
}
