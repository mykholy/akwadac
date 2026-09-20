<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

use App\Domain\Wallet\ValueObjects\Money;

final class ProviderQuote
{
    public function __construct(
        public readonly string $providerSku,
        public readonly Money $cost,
        public readonly bool $available = true,
        public readonly int $estimatedLatencyMs = 150
    ) {}
}
