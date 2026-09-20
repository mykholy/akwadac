<?php

declare(strict_types=1);

namespace App\Domain\Providers\Contracts;

use App\Domain\Providers\DataTransferObjects\ProductRequest;
use App\Domain\Providers\DataTransferObjects\ProviderBalance;
use App\Domain\Providers\DataTransferObjects\ProviderHealth;
use App\Domain\Providers\DataTransferObjects\ProviderOrderStatus;
use App\Domain\Providers\DataTransferObjects\ProviderPurchaseResult;
use App\Domain\Providers\DataTransferObjects\ProviderQuote;
use App\Domain\Providers\DataTransferObjects\PurchaseRequest;

interface ProviderInterface
{
    /**
     * Get unique internal provider code (e.g. DEMO_A, DEMO_B, DEMO_C).
     */
    public function getProviderCode(): string;

    /**
     * Retrieve provider account balance.
     */
    public function getBalance(): ProviderBalance;

    /**
     * Get real-time cost and availability quote for a product.
     */
    public function quote(ProductRequest $request): ProviderQuote;

    /**
     * Execute purchase transaction with supplier.
     */
    public function purchase(PurchaseRequest $request): ProviderPurchaseResult;

    /**
     * Poll order status during reconciliation of PENDING or UNKNOWN orders.
     */
    public function getOrderStatus(string $reference): ProviderOrderStatus;

    /**
     * Health check verifying latency and connectivity.
     */
    public function healthCheck(): ProviderHealth;
}
