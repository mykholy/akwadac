<?php

declare(strict_types=1);

namespace App\Domain\Providers\Services;

use App\Domain\Catalog\Models\Product;
use App\Domain\Providers\DataTransferObjects\EligibilityResult;
use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\KuwaitStar\EezeePayClient;
use App\Domain\Providers\KuwaitStar\KuwaitStarProvider;
use DomainException;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\ValueObjects\Money;

class CandidateFilter
{
    public function __construct(
        protected CircuitBreakerService $circuitBreaker
    ) {}

    public function evaluate(
        Provider $provider,
        ?ProviderProduct $providerProduct,
        Product $product,
        ProviderEnvironment $expectedEnvironment = ProviderEnvironment::DEMO
    ): EligibilityResult {
        if (! $provider->active) {
            return EligibilityResult::rejected('المورد معطّل حالياً في النظام.');
        }

        if ($provider->environment !== $expectedEnvironment) {
            return EligibilityResult::rejected("بيئة تشغيل المورد ({$provider->environment->value}) غير متطابقة مع بيئة الطلب.");
        }

        if ($expectedEnvironment === ProviderEnvironment::PRODUCTION
            && (! app(ProviderRegistry::class)->has($provider->code)
                || app(ProviderRegistry::class)->get($provider->code) instanceof \App\Domain\Providers\Demo\AbstractDemoProvider)) {
            return EligibilityResult::rejected('No real adapter registered.');
        }

        if ($provider->code === KuwaitStarProvider::CODE
            && (! EezeePayClient::ordersEnabled() || ! $product->isVoucher()
                || $expectedEnvironment !== ProviderEnvironment::PRODUCTION
                || $providerProduct?->cost_currency !== 'USD')) {
            return EligibilityResult::rejected('Kuwait Star is disabled or product is unsupported.');
        }

        if ($provider->config['maintenance'] ?? false) {
            return EligibilityResult::rejected('المورد في وضع الصيانة التقنية المجدولة.');
        }

        if (! $this->circuitBreaker->isAvailable($provider)) {
            return EligibilityResult::rejected('قاطع الدائرة مفتوح (Circuit Breaker OPEN) بسبب تكرار الأخطاء.');
        }

        if ($providerProduct === null) {
            return EligibilityResult::rejected('المنتج غير مربوط بهذا المورد.');
        }

        if (! $providerProduct->available) {
            return EligibilityResult::rejected('المنتج غير متوفر في مخزون المورد حالياً.');
        }

        try {
            ProviderCostConverter::convert($providerProduct->costMoney());
        } catch (DomainException) {
            return EligibilityResult::rejected('Provider currency conversion unavailable.');
        }

        $health = $provider->latestHealthMetric;
        if ($health) {
            $rollingSuccess = (float) $health->success_rate_rolling;
            if ($rollingSuccess < 0.20 && $health->circuit_state !== CircuitState::HALF_OPEN) {
                return EligibilityResult::rejected('معدل نجاح عمليات المورد أقل من الحد الأدنى المقبول (أقل من 20%).');
            }

            if ($health->balance_snapshot !== null) {
                $snapshot = Money::of($health->balance_snapshot, $providerProduct->cost_currency);
                $productCost = $providerProduct->costMoney();
                if ($snapshot->isLessThan($productCost)) {
                    return EligibilityResult::rejected('رصيد حساب المورد غير كافٍ لتنفيذ هذا الطلب.');
                }
            }
        }

        return EligibilityResult::eligible();
    }
}
