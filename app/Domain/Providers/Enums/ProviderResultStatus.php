<?php

declare(strict_types=1);

namespace App\Domain\Providers\Enums;

enum ProviderResultStatus: string
{
    case SUCCESS = 'SUCCESS';
    case PENDING = 'PENDING';
    case UNKNOWN = 'UNKNOWN';
    case FAILED = 'FAILED';
    case OUT_OF_STOCK = 'OUT_OF_STOCK';
    case UNAVAILABLE = 'UNAVAILABLE';

    public function isSuccess(): bool
    {
        return $this === self::SUCCESS;
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isUnknown(): bool
    {
        return $this === self::UNKNOWN;
    }

    public function isConfirmedFailure(): bool
    {
        return in_array($this, [self::FAILED, self::OUT_OF_STOCK, self::UNAVAILABLE], true);
    }

    public function allowsFailover(): bool
    {
        // Failover to another candidate is allowed ONLY for confirmed pre-purchase or confirmed non-executed failures
        return in_array($this, [self::OUT_OF_STOCK, self::UNAVAILABLE, self::FAILED], true);
    }
}
