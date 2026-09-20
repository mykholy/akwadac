<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\Provider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Provider>
 */
class ProviderFactory extends Factory
{
    protected $model = Provider::class;

    public function definition(): array
    {
        $code = 'PROV_'.strtoupper(fake()->unique()->lexify('???'));

        return [
            'code' => $code,
            'name' => 'Provider '.fake()->company(),
            'environment' => ProviderEnvironment::DEMO,
            'active' => true,
            'manual_priority' => fake()->numberBetween(0, 50),
            'config' => [
                'timeout_seconds' => 5,
                'api_url' => 'https://api.example.com',
            ],
        ];
    }

    public function production(): static
    {
        return $this->state(fn (array $attributes) => [
            'environment' => ProviderEnvironment::PRODUCTION,
        ]);
    }
}
