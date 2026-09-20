<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

final class EligibilityResult
{
    public function __construct(
        public readonly bool $isEligible,
        public readonly ?string $rejectionReason = null
    ) {}

    public static function eligible(): self
    {
        return new self(true, null);
    }

    public static function rejected(string $reason): self
    {
        return new self(false, $reason);
    }
}
