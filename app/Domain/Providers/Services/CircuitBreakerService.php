<?php

declare(strict_types=1);

namespace App\Domain\Providers\Services;

use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderHealthMetric;
use Illuminate\Support\Facades\Cache;

class CircuitBreakerService
{
    public function __construct(
        protected int $failureThreshold = 5,
        protected int $cooldownSeconds = 60
    ) {}

    public function isAvailable(Provider $provider): bool
    {
        $state = $this->getCircuitState($provider);

        if ($state === CircuitState::CLOSED) {
            return true;
        }

        if ($state === CircuitState::HALF_OPEN) {
            return true;
        }

        // OPEN state: check if cooldown has elapsed to allow HALF_OPEN trial
        $trippedAt = Cache::get($this->getTrippedAtKey($provider));
        if ($trippedAt && (now()->timestamp - (int) $trippedAt) >= $this->cooldownSeconds) {
            $this->setCircuitState($provider, CircuitState::HALF_OPEN);

            return true;
        }

        return false;
    }

    public function getCircuitState(Provider $provider): CircuitState
    {
        $cachedState = Cache::get($this->getStateCacheKey($provider));
        if ($cachedState instanceof CircuitState) {
            return $cachedState;
        }

        if (is_string($cachedState)) {
            return CircuitState::tryFrom($cachedState) ?? CircuitState::CLOSED;
        }

        $metric = $provider->latestHealthMetric;

        return $metric?->circuit_state ?? CircuitState::CLOSED;
    }

    public function recordSuccess(Provider $provider, int $latencyMs = 120): void
    {
        Cache::forget($this->getFailuresKey($provider));
        Cache::forget($this->getTrippedAtKey($provider));

        $currentState = $this->getCircuitState($provider);
        if ($currentState !== CircuitState::CLOSED) {
            $this->setCircuitState($provider, CircuitState::CLOSED);
        }
    }

    public function recordFailure(Provider $provider): void
    {
        $currentState = $this->getCircuitState($provider);

        if ($currentState === CircuitState::HALF_OPEN) {
            // A failure during half-open trial trips the circuit back to OPEN immediately
            $this->trip($provider);

            return;
        }

        $failuresKey = $this->getFailuresKey($provider);
        $failures = (int) Cache::get($failuresKey, 0) + 1;
        Cache::put($failuresKey, $failures, now()->addMinutes(10));

        if ($failures >= $this->failureThreshold) {
            $this->trip($provider);
        }
    }

    public function trip(Provider $provider): void
    {
        $this->setCircuitState($provider, CircuitState::OPEN);
        Cache::put($this->getTrippedAtKey($provider), now()->timestamp, now()->addHours(1));
    }

    public function reset(Provider $provider): void
    {
        Cache::forget($this->getFailuresKey($provider));
        Cache::forget($this->getTrippedAtKey($provider));
        $this->setCircuitState($provider, CircuitState::CLOSED);
    }

    public function setCircuitState(Provider $provider, CircuitState $state): void
    {
        Cache::put($this->getStateCacheKey($provider), $state->value, now()->addHours(24));

        $latest = $provider->latestHealthMetric;
        if ($latest) {
            $latest->update(['circuit_state' => $state]);
        } else {
            ProviderHealthMetric::create([
                'provider_id' => $provider->id,
                'circuit_state' => $state,
                'success_rate_rolling' => '1.00000',
                'latency_ms_p50' => 150,
                'latency_ms_p95' => 400,
                'calculated_at' => now(),
            ]);
        }
    }

    protected function getStateCacheKey(Provider $provider): string
    {
        return "provider:circuit_state:{$provider->id}";
    }

    protected function getFailuresKey(Provider $provider): string
    {
        return "provider:failures:{$provider->id}";
    }

    protected function getTrippedAtKey(Provider $provider): string
    {
        return "provider:circuit_tripped_at:{$provider->id}";
    }
}
