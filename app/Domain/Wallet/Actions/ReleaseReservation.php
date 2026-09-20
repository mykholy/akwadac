<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Actions;

use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Models\WalletTransaction;
use App\Domain\Wallet\Services\WalletLedgerService;
use App\Domain\Wallet\ValueObjects\Money;

class ReleaseReservation
{
    public function __construct(
        protected WalletLedgerService $ledgerService
    ) {}

    public function execute(
        Wallet $wallet,
        Money $amount,
        string $referenceType,
        string $referenceId,
        ?array $metadata = null
    ): WalletTransaction {
        return $this->ledgerService->release($wallet, $amount, $referenceType, $referenceId, $metadata);
    }
}
