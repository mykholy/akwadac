<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

use App\Domain\Providers\Enums\CircuitState;

final class ProviderHealth
{
    public function __construct(
        public readonly bool $healthy,
        public readonly int $latencyMs,
        public readonly CircuitState $circuitState = CircuitState::CLOSED,
        public readonly ?string $message = null
    ) {}
}
