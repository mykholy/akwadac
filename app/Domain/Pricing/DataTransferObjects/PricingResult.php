<?php

declare(strict_types=1);

namespace App\Domain\Pricing\DataTransferObjects;

use App\Domain\Pricing\Models\PricingRule;
use App\Domain\Wallet\ValueObjects\Money;

final class PricingResult
{
    public function __construct(
        public readonly Money $baseCost,
        public readonly Money $merchantCost,
        public readonly Money $suggestedRetailPrice,
        public readonly Money $expectedProfit,
        public readonly string $currency = 'EGP',
        public readonly ?PricingRule $appliedRule = null,
        public readonly bool $isAvailable = true,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'base_cost' => $this->baseCost->toDecimal(2),
            'merchant_cost' => $this->merchantCost->toDecimal(2),
            'suggested_retail_price' => $this->suggestedRetailPrice->toDecimal(2),
            'expected_profit' => $this->expectedProfit->toDecimal(2),
            'currency' => $this->currency,
            'is_available' => $this->isAvailable,
        ];
    }
}
