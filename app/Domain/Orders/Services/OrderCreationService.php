<?php

declare(strict_types=1);

namespace App\Domain\Orders\Services;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Catalog\Models\Product;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Jobs\ProcessOrderJob;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderStatusHistory;
use App\Domain\Pricing\Services\PricingCalculationService;
use App\Domain\Wallet\Actions\ReserveFunds;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderCreationService
{
    public function __construct(
        protected PricingCalculationService $pricingService,
        protected ReserveFunds $reserveFunds
    ) {}

    /**
     * Create order with idempotency check, price calculation, and wallet reservation.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createOrder(
        Merchant $merchant,
        MerchantUser $user,
        Product $product,
        string $idempotencyKey,
        array $payload = []
    ): Order {
        // 1. Idempotency Check: Return existing order without re-reserving
        $existingOrder = Order::query()
            ->where('merchant_id', $merchant->id)
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingOrder) {
            return $existingOrder;
        }

        // 2. Validate product availability
        if (! $product->active) {
            throw new DomainException('المنتج المحدد غير متاح حالياً.');
        }

        $pricing = $this->pricingService->calculate($product, $merchant);
        if (! $pricing->isAvailable) {
            throw new DomainException('المنتج غير متوفر بالمخزون لدى أي مورد حالياً.');
        }

        // 3. Create Order & Reserve Funds atomically
        return DB::transaction(function () use ($merchant, $user, $product, $idempotencyKey, $payload, $pricing) {
            $orderNumber = 'ORD-'.date('ymd').'-'.strtoupper(Str::random(6));

            // Reserve funds from merchant wallet
            $this->reserveFunds->execute(
                wallet: $merchant->wallet,
                amount: $pricing->merchantCost,
                referenceType: 'order',
                referenceId: $orderNumber,
                metadata: [
                    'product_id' => $product->id,
                    'product_name' => $product->name_ar,
                ]
            );

            // Create Order
            $order = Order::create([
                'order_number' => $orderNumber,
                'merchant_id' => $merchant->id,
                'merchant_user_id' => $user->id,
                'product_id' => $product->id,
                'status' => OrderStatus::BALANCE_RESERVED,
                'product_type' => $product->product_type,
                'merchant_cost' => $pricing->merchantCost->amount,
                'currency' => $pricing->currency,
                'input_payload' => $payload,
                'idempotency_key' => $idempotencyKey,
                'selected_provider_id' => null,
                'provider_reference' => null,
                'is_demo' => $merchant->is_demo,
            ]);

            // Status history
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => OrderStatus::CREATED,
                'to_status' => OrderStatus::BALANCE_RESERVED,
                'reason' => 'تم إنشاء الطلب وحجز الرصيد من المحفظة بنجاح',
                'metadata' => [
                    'amount' => $pricing->merchantCost->amount,
                    'currency' => $pricing->currency,
                ],
                'created_at' => now(),
            ]);

            // Audit log
            AuditLog::create([
                'actor_type' => 'merchant_user',
                'actor_id' => $user->id,
                'merchant_id' => $merchant->id,
                'event' => 'order.created',
                'subject_type' => 'order',
                'subject_id' => $order->id,
                'metadata' => [
                    'order_number' => $orderNumber,
                    'cost' => $pricing->merchantCost->amount,
                ],
                'created_at' => now(),
            ]);

            // Dispatch async fulfillment processing
            ProcessOrderJob::dispatch($order->id)->afterCommit();

            return $order;
        });
    }
}
