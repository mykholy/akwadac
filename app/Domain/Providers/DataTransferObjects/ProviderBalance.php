<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

use App\Domain\Wallet\ValueObjects\Money;

final class ProviderBalance
{
    public function __construct(
        public readonly string $providerCode,
        public readonly Money $available,
        public readonly string $currency = 'EGP'
    ) {}
}
