<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

use App\Domain\Providers\Enums\ProviderResultStatus;

final class ProviderOrderStatus
{
    /**
     * @param  array<string, mixed>  $rawPayload
     */
    public function __construct(
        public readonly ProviderResultStatus $status,
        public readonly string $providerReference,
        public readonly ?string $voucherCode = null,
        public readonly ?string $voucherSerial = null,
        public readonly array $rawPayload = [],
        public readonly ?string $message = null
    ) {}

    public function isSuccess(): bool
    {
        return $this->status->isSuccess();
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isConfirmedFailure(): bool
    {
        return $this->status->isConfirmedFailure();
    }
}
