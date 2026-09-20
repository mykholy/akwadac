<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Product;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Providers\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => 'ORD-'.strtoupper(Str::random(10)),
            'merchant_id' => Merchant::factory(),
            'merchant_user_id' => MerchantUser::factory(),
            'product_id' => Product::factory(),
            'status' => OrderStatus::CREATED,
            'product_type' => ProductType::VOUCHER,
            'merchant_cost' => '100.000000',
            'currency' => 'EGP',
            'input_payload' => ['sample' => 'data'],
            'idempotency_key' => (string) Str::uuid(),
            'selected_provider_id' => null,
            'provider_reference' => null,
            'is_demo' => true,
            'completed_at' => null,
        ];
    }

    public function success(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::SUCCESS,
            'selected_provider_id' => Provider::factory(),
            'provider_reference' => 'EXT-'.fake()->numerify('######'),
            'completed_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::FAILED,
        ]);
    }
}
