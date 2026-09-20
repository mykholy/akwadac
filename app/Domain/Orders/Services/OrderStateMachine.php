<?php

declare(strict_types=1);

namespace App\Domain\Orders\Services;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Events\OrderStatusChanged;
use App\Domain\Orders\Exceptions\InvalidOrderTransitionException;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderStatusHistory;
use Illuminate\Support\Facades\DB;

class OrderStateMachine
{
    /**
     * @var array<string, array<string>>
     */
    private const array ALLOWED_TRANSITIONS = [
        OrderStatus::CREATED->value => [
            OrderStatus::BALANCE_RESERVED->value,
            OrderStatus::FAILED->value,
        ],
        OrderStatus::BALANCE_RESERVED->value => [
            OrderStatus::ROUTING->value,
            OrderStatus::FAILED->value,
            OrderStatus::REFUNDED->value,
        ],
        OrderStatus::ROUTING->value => [
            OrderStatus::PROCESSING->value,
            OrderStatus::FAILED->value,
        ],
        OrderStatus::PROCESSING->value => [
            OrderStatus::SUCCESS->value,
            OrderStatus::PENDING->value,
            OrderStatus::UNKNOWN->value,
            OrderStatus::FAILED->value,
            OrderStatus::ROUTING->value,
        ],
        OrderStatus::PENDING->value => [
            OrderStatus::RECONCILED->value,
            OrderStatus::SUCCESS->value,
            OrderStatus::FAILED->value,
            OrderStatus::UNKNOWN->value,
        ],
        OrderStatus::UNKNOWN->value => [
            OrderStatus::RECONCILED->value,
            OrderStatus::SUCCESS->value,
            OrderStatus::FAILED->value,
        ],
        OrderStatus::RECONCILED->value => [
            OrderStatus::SUCCESS->value,
            OrderStatus::FAILED->value,
            OrderStatus::REFUNDED->value,
        ],
        OrderStatus::FAILED->value => [
            OrderStatus::REFUNDED->value,
        ],
        OrderStatus::SUCCESS->value => [],
        OrderStatus::REFUNDED->value => [],
    ];

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        if ($from === $to) {
            return false;
        }

        $allowed = self::ALLOWED_TRANSITIONS[$from->value] ?? [];

        return in_array($to->value, $allowed, true);
    }

    /**
     * @return array<OrderStatus>
     */
    public function getAllowedTransitions(OrderStatus $from): array
    {
        $allowedValues = self::ALLOWED_TRANSITIONS[$from->value] ?? [];

        return array_map(fn (string $val) => OrderStatus::from($val), $allowedValues);
    }

    /**
     * @param  array<string, mixed>|null  $metadata
     */
    public function transition(
        Order $order,
        OrderStatus $to,
        ?string $reason = null,
        ?array $metadata = null
    ): Order {
        $from = $order->status;

        if (! $this->canTransition($from, $to)) {
            throw new InvalidOrderTransitionException($from, $to, $reason ?? '');
        }

        return DB::transaction(function () use ($order, $from, $to, $reason, $metadata) {
            OrderStatusHistory::create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);

            $order->status = $to;

            if ($to === OrderStatus::SUCCESS) {
                $order->completed_at = now();
            }

            $order->save();

            OrderStatusChanged::dispatch($order, $from, $to, $reason, $metadata);

            return $order;
        });
    }
}
