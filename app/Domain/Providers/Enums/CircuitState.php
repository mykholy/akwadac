<?php

namespace App\Domain\Providers\Enums;

enum CircuitState: string
{
    case CLOSED = 'closed';
    case OPEN = 'open';
    case HALF_OPEN = 'half_open';

    public function label(): string
    {
        return match ($this) {
            self::CLOSED => 'مغلق (سليم ومتاح)',
            self::OPEN => 'مفتوح (معطل ومستبعد مؤقتًا)',
            self::HALF_OPEN => 'نصف مفتوح (تحت الاختبار)',
        };
    }
}
