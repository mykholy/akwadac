<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Merchants\Enums\MerchantUserRole;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<MerchantUser>
 */
class MerchantUserFactory extends Factory
{
    protected $model = MerchantUser::class;

    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'name' => fake()->name(),
            'phone' => '01'.fake()->numberBetween(0, 2).fake()->numerify('########'),
            'password' => Hash::make('password123'),
            'role' => MerchantUserRole::OWNER,
            'pin_hash' => Hash::make('1234'),
            'last_login_at' => now(),
        ];
    }

    public function staff(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => MerchantUserRole::STAFF,
        ]);
    }
}
