<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Models\ProviderAttempt;
use App\Domain\Providers\Enums\ProviderAttemptStatus;
use App\Domain\Providers\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ProviderAttempt>
 */
class ProviderAttemptFactory extends Factory
{
    protected $model = ProviderAttempt::class;

    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'provider_id' => Provider::factory(),
            'attempt_number' => 1,
            'status' => ProviderAttemptStatus::SUCCESS,
            'provider_reference' => 'EXT-'.fake()->numerify('######'),
            'request_fingerprint' => hash('sha256', Str::random(32)),
            'started_at' => now(),
            'finished_at' => now()->addMilliseconds(250),
            'latency_ms' => 250,
            'error_code' => null,
            'error_message_sanitized' => null,
            'metadata' => ['mock' => true],
        ];
    }
}
