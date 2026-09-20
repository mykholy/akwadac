<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Models\WalletTransaction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WalletTransaction>
 */
class WalletTransactionFactory extends Factory
{
    protected $model = WalletTransaction::class;

    public function definition(): array
    {
        return [
            'wallet_id' => Wallet::factory(),
            'type' => WalletTransactionType::DEMO_BONUS,
            'amount' => '1000.000000',
            'currency' => 'EGP',
            'reference_type' => 'manual',
            'reference_id' => 'ref_'.fake()->uuid(),
            'balance_available_after' => '1000.000000',
            'balance_reserved_after' => '0.000000',
            'metadata' => ['note' => 'Initial test bonus'],
            'created_at' => now(),
        ];
    }
}
