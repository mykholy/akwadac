<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

use App\Domain\Providers\Enums\ProviderResultStatus;
use DateTimeInterface;

final class ProviderPurchaseResult
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public readonly ProviderResultStatus $status,
        public readonly ?string $providerReference = null,
        public readonly ?string $voucherCode = null,
        public readonly ?string $voucherSerial = null,
        public readonly ?DateTimeInterface $expiryAt = null,
        public readonly array $rawPayload = [],
        public readonly int $latencyMs = 0,
        public readonly ?string $errorCode = null,
        public readonly ?string $errorMessage = null
    ) {}

    public function isSuccess(): bool
    {
        return $this->status->isSuccess();
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isUnknown(): bool
    {
        return $this->status->isUnknown();
    }

    public function isConfirmedFailure(): bool
    {
        return $this->status->isConfirmedFailure();
    }

    public function allowsFailover(): bool
    {
        return $this->status->allowsFailover();
    }
}
