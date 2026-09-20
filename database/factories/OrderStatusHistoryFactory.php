<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\OrderStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderStatusHistory>
 */
class OrderStatusHistoryFactory extends Factory
{
    protected $model = OrderStatusHistory::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'from_status' => OrderStatus::CREATED,
            'to_status' => OrderStatus::BALANCE_RESERVED,
            'reason' => 'Balance reserved successfully',
            'metadata' => ['amount' => '100.000000'],
            'created_at' => now(),
        ];
    }
}
