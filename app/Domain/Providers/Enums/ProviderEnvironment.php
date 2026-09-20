<?php

namespace App\Domain\Providers\Enums;

enum ProviderEnvironment: string
{
    case DEMO = 'demo';
    case PRODUCTION = 'production';

    public function label(): string
    {
        return match ($this) {
            self::DEMO => 'بيئة تجريبية (Demo)',
            self::PRODUCTION => 'بيئة إنتاجية (Production)',
        };
    }
}
