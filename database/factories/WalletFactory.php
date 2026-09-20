<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Merchants\Models\Merchant;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wallet>
 */
class WalletFactory extends Factory
{
    protected $model = Wallet::class;

    public function definition(): array
    {
        return [
            'merchant_id' => Merchant::factory(),
            'currency' => 'EGP',
            'available_balance' => '1000.000000',
            'reserved_balance' => '0.000000',
        ];
    }

    public function withBalance(string $available, string $reserved = '0.000000'): static
    {
        return $this->state(fn (array $attributes) => [
            'available_balance' => $available,
            'reserved_balance' => $reserved,
        ]);
    }
}
