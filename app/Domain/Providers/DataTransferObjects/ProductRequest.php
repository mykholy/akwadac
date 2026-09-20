<?php

declare(strict_types=1);

namespace App\Domain\Providers\DataTransferObjects;

final class ProductRequest
{
    public function __construct(
        public readonly string $productId,
        public readonly string $providerSku,
        public readonly string $currency = 'EGP'
    ) {}
}
