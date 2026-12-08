<?php

declare(strict_types=1);

namespace App\Domain\Orders\Services;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Fulfillment\Models\VoucherCode;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Jobs\ReconcileOrderJob;
use App\Domain\Orders\Models\Order;
use App\Domain\Providers\Enums\ProviderAttemptStatus;
use App\Domain\Providers\Services\ProviderRegistry;
use App\Domain\Wallet\Services\WalletLedgerService;
use Illuminate\Support\Facades\Log;

class OrderReconciliationService
{
    public function __construct(
        protected OrderStateMachine $stateMachine,
        protected ProviderRegistry $providerRegistry,
        protected WalletLedgerService $walletLedger
    ) {}

    public function reconcile(Order $order, int $attempt = 1, int $maxAttempts = 5): void
    {
        // Only orders in PENDING or UNKNOWN can be reconciled
        if (! in_array($order->status, [OrderStatus::PENDING, OrderStatus::UNKNOWN], true)) {
            Log::info("Order [{$order->id}] is in status [{$order->status->value}] - skipping reconciliation.");

            return;
        }

        $provider = $order->selectedProvider;
        if (! $provider || ! $order->provider_reference) {
            Log::warning("Order [{$order->id}] missing provider or reference for reconciliation.");

            return;
        }

        $providerInstance = $this->providerRegistry->get($provider->code);
        $statusResult = $providerInstance->getOrderStatus($order->provider_reference);

        if ($statusResult->isSuccess() && ($order->product_type !== ProductType::VOUCHER || $statusResult->voucherCode || $order->voucherCode)) {
            // First transition to RECONCILED, then to SUCCESS
            $this->stateMachine->transition(
                $order,
                OrderStatus::RECONCILED,
                'تم تأكيد نجاح العملية من سجلات المورد بعد المطابقة.',
                ['provider_reference' => $order->provider_reference]
            );

            // Update latest attempt if exists
            $latestAttempt = $order->providerAttempts()->latest('attempt_number')->first();
            $latestAttempt?->update(['status' => ProviderAttemptStatus::RECONCILED]);

            // Fulfill Voucher
            if ($order->product_type === ProductType::VOUCHER && $statusResult->voucherCode && ! $order->voucherCode) {
                VoucherCode::create([
                    'order_id' => $order->id,
                    'code_encrypted' => $statusResult->voucherCode,
                    'serial_encrypted' => $statusResult->voucherSerial,
                    'expiry_at' => now()->addYear(),
                ]);
            }

            // Settle reservation
            $this->walletLedger->settle(
                wallet: $order->merchant->wallet,
                amount: $order->costMoney(),
                referenceType: 'order',
                referenceId: $order->id,
                metadata: ['description' => "تسوية قيمة الطلب {$order->order_number} بعد المطابقة"]
            );

            $this->stateMachine->transition(
                $order,
                OrderStatus::SUCCESS,
                'اكتملت العملية ومطابقة الطلب بنجاح وتم تسليم الخدمة.',
                ['reconciliation_status' => 'SUCCESS']
            );

            $order->update(['completed_at' => now()]);

            return;
        }

        if ($statusResult->isConfirmedFailure()) {
            $this->stateMachine->transition(
                $order,
                OrderStatus::RECONCILED,
                'أكد المورد عدم تنفيذ العملية بعد المطابقة.'
            );

            $latestAttempt = $order->providerAttempts()->latest('attempt_number')->first();
            $latestAttempt?->update(['status' => ProviderAttemptStatus::FAILED]);

            $this->stateMachine->transition(
                $order,
                OrderStatus::FAILED,
                $statusResult->message ?? 'أكد المورد فشل تنفيذ العملية.'
            );

            $this->walletLedger->release(
                wallet: $order->merchant->wallet,
                amount: $order->costMoney(),
                referenceType: 'order',
                referenceId: $order->id,
                metadata: ['description' => "إلغاء حجز الرصيد بعد تأكيد فشل العملية من المورد للطلب {$order->order_number}"]
            );

            $this->stateMachine->transition(
                $order,
                OrderStatus::REFUNDED,
                'تم رد الرصيد المحجوز بالكامل إلى المحفظة.'
            );

            return;
        }

        // Still PENDING or UNKNOWN: retry with exponential backoff if under max attempts
        if ($attempt < $maxAttempts) {
            $delaySeconds = min(60, 5 * (2 ** ($attempt - 1))); // 5s, 10s, 20s, 40s, 60s
            ReconcileOrderJob::dispatch($order->id, $attempt + 1)->delay(now()->addSeconds($delaySeconds));
        } else {
            Log::warning("Order [{$order->id}] reached max reconciliation attempts without definitive resolution.");
        }
    }
}
