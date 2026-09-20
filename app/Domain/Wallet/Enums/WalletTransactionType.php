<?php

namespace App\Domain\Wallet\Enums;

enum WalletTransactionType: string
{
    case DEMO_BONUS = 'demo_bonus';
    case CREDIT = 'credit';
    case RESERVE = 'reserve';
    case RELEASE = 'release';
    case DEBIT = 'debit';
    case REFUND = 'refund';
    case ADJUSTMENT = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::DEMO_BONUS => 'رصيد تجريبي ترحيبي',
            self::CREDIT => 'إيداع رصيد',
            self::RESERVE => 'حجز رصيد للطلب',
            self::RELEASE => 'إلغاء حجز الرصيد',
            self::DEBIT => 'خصم نهائي للطلب',
            self::REFUND => 'استرجاع رصيد',
            self::ADJUSTMENT => 'تسوية رصيد يدوية',
        };
    }
}
