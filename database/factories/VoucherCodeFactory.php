<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Fulfillment\Models\VoucherCode;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VoucherCode>
 */
class VoucherCodeFactory extends Factory
{
    protected $model = VoucherCode::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'code_encrypted' => 'TEST-VOUCHER-'.fake()->numerify('####-####-####'),
            'serial_encrypted' => 'SN-'.fake()->numerify('##########'),
            'expiry_at' => now()->addYear(),
            'revealed_at' => null,
            'first_revealed_by' => null,
        ];
    }

    public function revealed(?MerchantUser $user = null): static
    {
        return $this->state(fn (array $attributes) => [
            'revealed_at' => now(),
            'first_revealed_by' => $user?->id ?? MerchantUser::factory(),
        ]);
    }
}
