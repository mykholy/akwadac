<?php

declare(strict_types=1);

namespace App\Domain\Providers\Demo;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Providers\Contracts\ProviderInterface;
use App\Domain\Providers\DataTransferObjects\ProductRequest;
use App\Domain\Providers\DataTransferObjects\ProviderBalance;
use App\Domain\Providers\DataTransferObjects\ProviderHealth;
use App\Domain\Providers\DataTransferObjects\ProviderOrderStatus;
use App\Domain\Providers\DataTransferObjects\ProviderPurchaseResult;
use App\Domain\Providers\DataTransferObjects\ProviderQuote;
use App\Domain\Providers\DataTransferObjects\PurchaseRequest;
use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\DemoScenario;
use App\Domain\Providers\Enums\ProviderResultStatus;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Providers\Services\DemoScenarioEngine;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Support\Str;

abstract class AbstractDemoProvider implements ProviderInterface
{
    public function __construct(
        protected DemoScenarioEngine $scenarioEngine
    ) {}

    abstract public function getProviderCode(): string;

    public function getBalance(): ProviderBalance
    {
        $provider = Provider::where('code', $this->getProviderCode())->first();
        $balance = $provider?->latestHealthMetric?->balance_snapshot ?? '100000.000000';

        return new ProviderBalance(
            providerCode: $this->getProviderCode(),
            available: Money::of($balance, 'EGP'),
            currency: 'EGP'
        );
    }

    public function quote(ProductRequest $request): ProviderQuote
    {
        $provider = Provider::where('code', $this->getProviderCode())->first();
        $providerProduct = ProviderProduct::where('provider_id', $provider?->id)
            ->where('provider_sku', $request->providerSku)
            ->first();

        $cost = $providerProduct ? $providerProduct->costMoney() : Money::zero();
        $isAvailable = $providerProduct ? $providerProduct->available : false;

        return new ProviderQuote(
            providerSku: $request->providerSku,
            cost: $cost,
            available: $isAvailable,
            estimatedLatencyMs: 120
        );
    }

    public function purchase(PurchaseRequest $request): ProviderPurchaseResult
    {
        $provider = Provider::where('code', $this->getProviderCode())->first();
        $providerProduct = ProviderProduct::where('provider_id', $provider?->id)
            ->where('provider_sku', $request->providerSku)
            ->first();

        $metadata = $providerProduct?->provider_metadata ?? [];
        $scenario = $this->scenarioEngine->determineScenario(
            $this->getProviderCode(),
            $request->providerSku,
            $metadata
        );

        $providerRef = 'DEMO-REF-'.strtoupper(Str::random(10));
        $latencyMs = match ($scenario) {
            DemoScenario::SLOW_SUCCESS => 850,
            DemoScenario::TIMEOUT_UNKNOWN => 2000,
            default => 120,
        };

        switch ($scenario) {
            case DemoScenario::OUT_OF_STOCK:
                return new ProviderPurchaseResult(
                    status: ProviderResultStatus::OUT_OF_STOCK,
                    providerReference: null,
                    rawPayload: ['message' => 'Supplier out of inventory for requested SKU.'],
                    latencyMs: $latencyMs,
                    errorCode: 'ERR_OUT_OF_STOCK',
                    errorMessage: 'المخزون غير كافٍ لدى المورد.'
                );

            case DemoScenario::PROVIDER_UNAVAILABLE:
                return new ProviderPurchaseResult(
                    status: ProviderResultStatus::UNAVAILABLE,
                    providerReference: null,
                    rawPayload: ['message' => 'Supplier service maintenance in progress.'],
                    latencyMs: $latencyMs,
                    errorCode: 'ERR_SERVICE_UNAVAILABLE',
                    errorMessage: 'خدمة المورد غير متاحة حالياً.'
                );

            case DemoScenario::CONFIRMED_FAILURE:
                return new ProviderPurchaseResult(
                    status: ProviderResultStatus::FAILED,
                    providerReference: $providerRef,
                    rawPayload: ['message' => 'Supplier rejected transaction.'],
                    latencyMs: $latencyMs,
                    errorCode: 'ERR_TRANSACTION_REJECTED',
                    errorMessage: 'تم رفض العملية من قِبل المورد.'
                );

            case DemoScenario::TIMEOUT_UNKNOWN:
                return new ProviderPurchaseResult(
                    status: ProviderResultStatus::UNKNOWN,
                    providerReference: $providerRef,
                    rawPayload: ['message' => 'HTTP Socket Timeout after request transmission.'],
                    latencyMs: $latencyMs,
                    errorCode: 'ERR_TIMEOUT_UNKNOWN',
                    errorMessage: 'انقطاع الاتصال بعد إرسال الطلب، النتيجة قيد التحقق والمطابقة.'
                );

            case DemoScenario::PENDING_THEN_SUCCESS:
                return new ProviderPurchaseResult(
                    status: ProviderResultStatus::PENDING,
                    providerReference: $providerRef,
                    rawPayload: ['message' => 'Order accepted by supplier and is queued for fulfillment.'],
                    latencyMs: $latencyMs
                );

            case DemoScenario::NORMAL_SUCCESS:
            case DemoScenario::SLOW_SUCCESS:
            default:
                $voucherCode = null;
                $voucherSerial = null;

                if ($request->productType === ProductType::VOUCHER) {
                    $voucherData = $this->scenarioEngine->generateDemoVoucher($this->getProviderCode());
                    $voucherCode = $voucherData['code'];
                    $voucherSerial = $voucherData['serial'];
                }

                return new ProviderPurchaseResult(
                    status: ProviderResultStatus::SUCCESS,
                    providerReference: $providerRef,
                    voucherCode: $voucherCode,
                    voucherSerial: $voucherSerial,
                    expiryAt: now()->addYear(),
                    rawPayload: [
                        'status' => 'COMPLETED',
                        'supplier' => $this->getProviderCode(),
                        'executed_at' => now()->toIso8601String(),
                    ],
                    latencyMs: $latencyMs
                );
        }
    }

    public function getOrderStatus(string $reference): ProviderOrderStatus
    {
        // Deterministic reconciliation: For demo orders that were pending/timeout,
        // querying status confirms supplier execution succeeded.
        $voucherData = $this->scenarioEngine->generateDemoVoucher($this->getProviderCode());

        return new ProviderOrderStatus(
            status: ProviderResultStatus::SUCCESS,
            providerReference: $reference,
            voucherCode: $voucherData['code'],
            voucherSerial: $voucherData['serial'],
            rawPayload: [
                'reconciliation_status' => 'CONFIRMED_SUCCESS',
                'queried_at' => now()->toIso8601String(),
            ],
            message: 'تم التحقق من نجاح العملية لدى المورد واكتمالها بنجاح.'
        );
    }

    public function healthCheck(): ProviderHealth
    {
        $provider = Provider::where('code', $this->getProviderCode())->first();
        $metric = $provider?->latestHealthMetric;

        $isHealthy = $metric ? $metric->circuit_state !== CircuitState::OPEN : true;

        return new ProviderHealth(
            healthy: $isHealthy,
            latencyMs: $metric?->latency_ms_p50 ?? 120,
            circuitState: $metric?->circuit_state ?? CircuitState::CLOSED,
            message: $isHealthy ? 'Supplier API operational.' : 'Circuit breaker open.'
        );
    }
}
