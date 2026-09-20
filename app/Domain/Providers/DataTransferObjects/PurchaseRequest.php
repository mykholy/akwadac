<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Wallet\ValueObjects\Money;

final class PurchaseRequest
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly string $orderId,
        public readonly string $orderNumber,
        public readonly string $productId,
        public readonly string $providerSku,
        public readonly Money $amount,
        public readonly ProductType $productType,
        public readonly array $payload = [],
        public readonly int $attemptNumber = 1,
        public readonly string $idempotencyKey = ''
    ) {}
}
