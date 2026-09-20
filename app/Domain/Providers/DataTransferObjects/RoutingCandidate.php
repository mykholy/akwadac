<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\ValueObjects\Money;

final class RoutingCandidate
{
    /**
     * @param  array<string, float>  $scoreBreakdown
     */
    public function __construct(
        public readonly Provider $provider,
        public readonly ProviderProduct $providerProduct,
        public readonly float $score,
        public readonly array $scoreBreakdown = []
    ) {}

    public function providerCode(): string
    {
        return $this->provider->code;
    }

    public function providerCost(): Money
    {
        return $this->providerProduct->costMoney();
    }
}
