<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Fulfillment\Enums\RevealAction;
use App\Domain\Fulfillment\Models\CodeRevealLog;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CodeRevealLog>
 */
class CodeRevealLogFactory extends Factory
{
    protected $model = CodeRevealLog::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'merchant_user_id' => MerchantUser::factory(),
            'action' => RevealAction::FIRST_REVEAL,
            'device_metadata' => [
                'user_agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X)',
                'ip' => '127.0.0.1',
            ],
            'created_at' => now(),
        ];
    }
}
