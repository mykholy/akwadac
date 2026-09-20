<?php

namespace App\Domain\Fulfillment\Enums;

enum RevealAction: string
{
    case FIRST_REVEAL = 'first_reveal';
    case RE_REVEAL = 're_reveal';
    case COPY = 'copy';
    case PRINT = 'print';
    case REPRINT = 'reprint';

    public function label(): string
    {
        return match ($this) {
            self::FIRST_REVEAL => 'كشف الكود لأول مرة',
            self::RE_REVEAL => 'إعادة كشف الكود (معتمد)',
            self::COPY => 'نسخ الكود',
            self::PRINT => 'طباعة الإيصال',
            self::REPRINT => 'إعادة طباعة الإيصال',
        };
    }
}
