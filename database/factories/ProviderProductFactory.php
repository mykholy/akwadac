<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Models\Product;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderProduct>
 */
class ProviderProductFactory extends Factory
{
    protected $model = ProviderProduct::class;

    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'product_id' => Product::factory(),
            'provider_sku' => 'SKU_'.fake()->unique()->numerify('#####'),
            'provider_cost' => '95.000000',
            'cost_currency' => 'EGP',
            'available' => true,
            'provider_metadata' => ['stock' => 100],
            'last_synced_at' => now(),
        ];
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes) => [
            'available' => false,
        ]);
    }
}
