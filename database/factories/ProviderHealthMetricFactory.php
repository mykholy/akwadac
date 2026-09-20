<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderHealthMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProviderHealthMetric>
 */
class ProviderHealthMetricFactory extends Factory
{
    protected $model = ProviderHealthMetric::class;

    public function definition(): array
    {
        return [
            'provider_id' => Provider::factory(),
            'success_rate_rolling' => '0.99000',
            'latency_ms_p50' => 150,
            'latency_ms_p95' => 350,
            'balance_snapshot' => '50000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ];
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'circuit_state' => CircuitState::OPEN,
            'success_rate_rolling' => '0.20000',
        ]);
    }
}
