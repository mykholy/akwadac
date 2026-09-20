<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Services;

use App\Domain\Catalog\Models\Product;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Pricing\DataTransferObjects\PricingResult;
use App\Domain\Pricing\Enums\MarkupType;
use App\Domain\Pricing\Models\PricingRule;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\ValueObjects\Money;

class PricingCalculationService
{
    /**
     * Calculate merchant cost, retail price, and expected profit for a given product.
     */
    public function calculate(Product $product, ?Merchant $merchant = null): PricingResult
    {
        // Find the lowest active, available provider cost
        $availableProviderProducts = $product->providerProducts()
            ->where('available', true)
            ->whereHas('provider', fn ($q) => $q->where('active', true))
            ->orderBy('provider_cost', 'asc')
            ->get();

        if ($availableProviderProducts->isEmpty()) {
            $fallbackCost = $product->face_value ? Money::of($product->face_value, $product->face_currency ?? 'EGP') : Money::zero();

            return new PricingResult(
                baseCost: $fallbackCost,
                merchantCost: $fallbackCost,
                suggestedRetailPrice: $fallbackCost,
                expectedProfit: Money::zero($fallbackCost->currency),
                currency: $fallbackCost->currency,
                appliedRule: null,
                isAvailable: false,
            );
        }

        /** @var ProviderProduct $bestProviderProduct */
        $bestProviderProduct = $availableProviderProducts->first();

        return $this->calculateForProvider($product, $bestProviderProduct, $merchant);
    }

    /**
     * Calculate pricing based on a specific provider product quote.
     */
    public function calculateForProvider(
        Product $product,
        ProviderProduct $providerProduct,
        ?Merchant $merchant = null
    ): PricingResult {
        $baseCost = $providerProduct->costMoney();
        $currency = $baseCost->currency;

        $rule = $this->findApplicableRule($product->id, $merchant?->id);

        if ($rule) {
            $merchantCost = $this->applyMarkup($baseCost, $rule->markup_type, $rule->markup_value);
        } else {
            // Default 3% markup over provider base cost
            $merchantCost = $baseCost->add($baseCost->percentage('3.000000'));
        }

        // Suggested Retail Price calculation
        $suggestedRetail = $this->determineSuggestedRetailPrice($product, $merchantCost, $rule);
        $expectedProfit = $suggestedRetail->isGreaterThanOrEqualTo($merchantCost)
            ? $suggestedRetail->subtract($merchantCost)
            : Money::zero($currency);

        return new PricingResult(
            baseCost: $baseCost,
            merchantCost: $merchantCost,
            suggestedRetailPrice: $suggestedRetail,
            expectedProfit: $expectedProfit,
            currency: $currency,
            appliedRule: $rule,
            isAvailable: true,
        );
    }

    /**
     * Find highest priority pricing rule for product & merchant.
     */
    public function findApplicableRule(string $productId, ?string $merchantId): ?PricingRule
    {
        $query = PricingRule::query()->where('active', true);

        // 1. Check Product + Merchant specific
        if ($merchantId) {
            $specific = (clone $query)->where('product_id', $productId)
                ->where('merchant_id', $merchantId)
                ->orderBy('priority', 'desc')
                ->first();

            if ($specific) {
                return $specific;
            }

            // 2. Check Merchant specific rule
            $merchantRule = (clone $query)->whereNull('product_id')
                ->where('merchant_id', $merchantId)
                ->orderBy('priority', 'desc')
                ->first();

            if ($merchantRule) {
                return $merchantRule;
            }
        }

        // 3. Check Product specific rule
        $productRule = (clone $query)->where('product_id', $productId)
            ->whereNull('merchant_id')
            ->orderBy('priority', 'desc')
            ->first();

        if ($productRule) {
            return $productRule;
        }

        // 4. Global default rule
        return (clone $query)->whereNull('product_id')
            ->whereNull('merchant_id')
            ->orderBy('priority', 'desc')
            ->first();
    }

    private function applyMarkup(Money $base, MarkupType $type, string $value): Money
    {
        if ($type === MarkupType::FIXED) {
            return $base->add(Money::of($value, $base->currency));
        }

        // Percentage markup
        $markupAmount = $base->percentage($value);

        return $base->add($markupAmount);
    }

    private function determineSuggestedRetailPrice(Product $product, Money $merchantCost, ?PricingRule $rule): Money
    {
        // If face_value is provided and exceeds merchant cost, it's the natural retail price
        if ($product->face_value !== null) {
            $faceMoney = Money::of($product->face_value, $product->face_currency ?? $merchantCost->currency);
            if ($faceMoney->isGreaterThanOrEqualTo($merchantCost)) {
                return $faceMoney;
            }
        }

        // Otherwise apply suggested retail markup from rule if defined
        if ($rule && $rule->suggested_retail_markup !== null) {
            return $this->applyMarkup($merchantCost, $rule->markup_type, $rule->suggested_retail_markup);
        }

        // Default: 8% retail markup above merchant cost
        return $merchantCost->add($merchantCost->percentage('8.000000'));
    }
}
