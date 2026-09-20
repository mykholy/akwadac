<?php

namespace App\Domain\Pricing\Enums;

enum MarkupType: string
{
    case FIXED = 'fixed';
    case PERCENTAGE = 'percentage';

    public function label(): string
    {
        return match ($this) {
            self::FIXED => 'هامش ربح ثابت (مبلغ)',
            self::PERCENTAGE => 'هامش ربح نسبي (نسبة مئوية)',
        };
    }
}
