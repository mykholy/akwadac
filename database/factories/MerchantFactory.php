<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Merchant>
 */
class MerchantFactory extends Factory
{
    protected $model = Merchant::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'phone' => '01'.fake()->numberBetween(0, 2).fake()->numerify('########'),
            'status' => MerchantStatus::ACTIVE,
            'is_demo' => true,
        ];
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => MerchantStatus::SUSPENDED,
        ]);
    }

    public function production(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_demo' => false,
        ]);
    }
}
