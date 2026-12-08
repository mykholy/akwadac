<?php

declare(strict_types=1);

namespace App\Domain\Orders\Services;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Fulfillment\Models\VoucherCode;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Jobs\ReconcileOrderJob;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\ProviderAttempt;
use App\Domain\Providers\DataTransferObjects\PurchaseRequest;
use App\Domain\Providers\Enums\ProviderAttemptStatus;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Services\CircuitBreakerService;
use App\Domain\Providers\Services\ProviderRegistry;
use App\Domain\Providers\Services\ProviderCostConverter;
use App\Domain\Providers\Services\RoutingEngine;
use App\Domain\Wallet\Services\WalletLedgerService;
use Illuminate\Support\Facades\Log;

class OrderProcessingService
{
    public function __construct(
        protected OrderStateMachine $stateMachine,
        protected RoutingEngine $routingEngine,
        protected ProviderRegistry $providerRegistry,
        protected CircuitBreakerService $circuitBreaker,
        protected WalletLedgerService $walletLedger
    ) {}

    public function process(Order $order): void
    {
        // Must be in BALANCE_RESERVED or ROUTING to process
        if (! in_array($order->status, [OrderStatus::BALANCE_RESERVED, OrderStatus::ROUTING], true)) {
            Log::info("Order [{$order->id}] is in status [{$order->status->value}] - skipping processing.");

            return;
        }

        // 1. Transition to ROUTING if not already
        if ($order->status === OrderStatus::BALANCE_RESERVED) {
            $this->stateMachine->transition(
                $order,
                OrderStatus::ROUTING,
                'بدء تحديد مسار التوريد الأنسب ومطابقة الموردين المؤهلين.'
            );
        }

        // 2. Execute Routing
        $environment = $order->is_demo ? ProviderEnvironment::DEMO : ProviderEnvironment::PRODUCTION;
        $decision = $this->routingEngine->route($order->product, $environment);

        // Record routing audit
        $history = $order->statusHistory()->latest('created_at')->first();
        if ($history) {
            $history->update(['metadata' => array_merge($history->metadata ?? [], ['routing' => $decision->toAuditPayload()])]);
        }

        // 3. If no candidate available, fail and refund
        $eligible = array_values(array_filter($decision->eligibleCandidates, function ($candidate) use ($order) {
            if ($order->is_demo) {
                return true;
            }
            try {
                return ! ProviderCostConverter::convert($candidate->providerCost(), $order->currency)->isGreaterThan($order->costMoney());
            } catch (\DomainException) {
                return false;
            }
        }));
        if ($eligible === []) {
            $this->stateMachine->transition(
                $order,
                OrderStatus::FAILED,
                'لا يوجد مورد مؤهل ومتاح حالياً لتنفيذ الطلب.'
            );

            $this->walletLedger->release(
                wallet: $order->merchant->wallet,
                amount: $order->costMoney(),
                referenceType: 'order',
                referenceId: $order->id,
                metadata: ['description' => "إلغاء حجز الرصيد لعدم توفر مورد متاح للطلب {$order->order_number}"]
            );

            $this->stateMachine->transition(
                $order,
                OrderStatus::REFUNDED,
                'تم تحرير الرصيد المحجوز بالكامل إلى المحفظة.'
            );

            return;
        }

        // 4. Iterate over candidates (primary + failovers)
        $candidates = $eligible;
        $attemptCount = $order->providerAttempts()->count();

        foreach ($candidates as $index => $candidate) {
            $attemptNumber = $attemptCount + $index + 1;

            // Transition to PROCESSING
            $this->stateMachine->transition(
                $order,
                OrderStatus::PROCESSING,
                "جارٍ إرسال الطلب إلى المورد ({$candidate->providerCode()})",
                ['provider_code' => $candidate->providerCode(), 'attempt' => $attemptNumber]
            );

            $order->update(['selected_provider_id' => $candidate->provider->id]);

            // Create ProviderAttempt
            $attempt = ProviderAttempt::create([
                'order_id' => $order->id,
                'provider_id' => $candidate->provider->id,
                'attempt_number' => $attemptNumber,
                'status' => ProviderAttemptStatus::SENT,
                'request_fingerprint' => hash('sha256', $order->id.$candidate->providerCode().$attemptNumber),
                'started_at' => now(),
            ]);

            $providerInstance = $this->providerRegistry->get($candidate->providerCode());

            $purchaseRequest = new PurchaseRequest(
                orderId: $order->id,
                orderNumber: $order->order_number,
                productId: $order->product_id,
                providerSku: $candidate->providerProduct->provider_sku,
                amount: $candidate->providerCost(),
                productType: $order->product_type,
                payload: $order->input_payload ?? [],
                attemptNumber: $attemptNumber,
                idempotencyKey: $order->idempotency_key
            );

            $result = $providerInstance->purchase($purchaseRequest);

            // Update attempt
            $attempt->update([
                'finished_at' => now(),
                'latency_ms' => $result->latencyMs,
                'provider_reference' => $result->providerReference,
                'error_code' => $result->errorCode,
                'error_message_sanitized' => $result->errorMessage,
                'metadata' => $result->rawPayload,
            ]);

            // Handle result statuses
            if ($result->isSuccess()) {
                $attempt->update(['status' => ProviderAttemptStatus::SUCCESS]);
                $this->circuitBreaker->recordSuccess($candidate->provider, $result->latencyMs);

                $order->update([
                    'provider_reference' => $result->providerReference,
                    'completed_at' => now(),
                ]);

                // Fulfill Voucher
                if ($order->product_type === ProductType::VOUCHER && $result->voucherCode) {
                    VoucherCode::create([
                        'order_id' => $order->id,
                        'code_encrypted' => $result->voucherCode,
                        'serial_encrypted' => $result->voucherSerial,
                        'expiry_at' => $result->expiryAt,
                    ]);
                }

                // Settle reservation
                $this->walletLedger->settle(
                    wallet: $order->merchant->wallet,
                    amount: $order->costMoney(),
                    referenceType: 'order',
                    referenceId: $order->id,
                    metadata: ['description' => "تسوية قيمة الطلب {$order->order_number}"]
                );

                $this->stateMachine->transition(
                    $order,
                    OrderStatus::SUCCESS,
                    'تم تنفيذ الطلب بنجاح وتسليم المنتج للمتجر.',
                    ['provider_reference' => $result->providerReference]
                );

                return;
            }

            if ($result->isUnknown()) {
                $attempt->update(['status' => ProviderAttemptStatus::UNKNOWN]);
                $this->circuitBreaker->recordFailure($candidate->provider);

                $order->update(['provider_reference' => $result->providerReference]);

                $this->stateMachine->transition(
                    $order,
                    OrderStatus::UNKNOWN,
                    'انقطع الاتصال بعد إرسال الطلب، النتيجة قيد التحقق والمطابقة مع المورد لمنع الازدواج.',
                    ['provider_reference' => $result->providerReference]
                );

                // Strictly NO retry or failover; dispatch reconciliation job
                ReconcileOrderJob::dispatch($order->id)->delay(now()->addSeconds(5));

                return;
            }

            if ($result->isPending()) {
                $attempt->update(['status' => ProviderAttemptStatus::PENDING]);

                $order->update(['provider_reference' => $result->providerReference]);

                $this->stateMachine->transition(
                    $order,
                    OrderStatus::PENDING,
                    'الطلب قيد التنفيذ لدى المورد، جارٍ المتابعة التلقائية.',
                    ['provider_reference' => $result->providerReference]
                );

                // Strictly NO retry; dispatch reconciliation job
                ReconcileOrderJob::dispatch($order->id)->delay(now()->addSeconds(5));

                return;
            }

            // Confirmed Failure / Out of stock / Unavailable
            $attempt->update(['status' => ProviderAttemptStatus::FAILED]);
            $this->circuitBreaker->recordFailure($candidate->provider);

            $hasMoreCandidates = isset($candidates[$index + 1]);

            if ($result->allowsFailover() && $hasMoreCandidates) {
                // Failover to next candidate in ranking
                $this->stateMachine->transition(
                    $order,
                    OrderStatus::ROUTING,
                    "فشل المورد ({$candidate->providerCode()})، جارٍ التحويل إلى المورد البديل التالي في قائمة الأولويات.",
                    ['failed_provider' => $candidate->providerCode(), 'error' => $result->errorMessage]
                );

                continue;
            }

            // No more candidates or failover not allowed -> fail and refund
            $this->stateMachine->transition(
                $order,
                OrderStatus::FAILED,
                $result->errorMessage ?? 'فشل تنفيذ الطلب لدى جميع الموردين المتاحين.'
            );

            $this->walletLedger->release(
                wallet: $order->merchant->wallet,
                amount: $order->costMoney(),
                referenceType: 'order',
                referenceId: $order->id,
                metadata: ['description' => "إلغاء حجز الرصيد لفشل تنفيذ الطلب {$order->order_number}"]
            );

            $this->stateMachine->transition(
                $order,
                OrderStatus::REFUNDED,
                'تم رد الرصيد المحجوز بالكامل إلى المحفظة.'
            );

            return;
        }
    }
}
