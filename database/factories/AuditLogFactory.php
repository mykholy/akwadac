<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Audit\Models\AuditLog;
use App\Domain\Merchants\Models\Merchant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    protected $model = AuditLog::class;

    public function definition(): array
    {
        return [
            'actor_type' => 'merchant_user',
            'actor_id' => fake()->uuid(),
            'merchant_id' => Merchant::factory(),
            'event' => 'order.created',
            'subject_type' => 'order',
            'subject_id' => fake()->uuid(),
            'metadata' => ['ip' => '127.0.0.1'],
            'created_at' => now(),
        ];
    }
}
