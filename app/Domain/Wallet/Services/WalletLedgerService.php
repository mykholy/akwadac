<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Services;

use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\Exceptions\InsufficientFundsException;
use App\Domain\Wallet\Exceptions\InvalidWalletOperationException;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Models\WalletTransaction;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

class WalletLedgerService
{
    /**
     * Credit funds to wallet available balance.
     */
    public function credit(
        Wallet $wallet,
        Money $amount,
        string $referenceType,
        string $referenceId,
        ?array $metadata = null,
        WalletTransactionType $type = WalletTransactionType::CREDIT
    ): WalletTransaction {
        if (! $amount->isPositive()) {
            throw new InvalidWalletOperationException('Credit amount must be strictly positive.');
        }

        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId, $metadata, $type) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::query()->where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $newAvailable = $lockedWallet->availableBalanceMoney()->add($amount);

            $lockedWallet->update([
                'available_balance' => $newAvailable->amount,
            ]);

            return WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'type' => $type,
                'amount' => $amount->amount,
                'currency' => $amount->currency,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'balance_available_after' => $newAvailable->amount,
                'balance_reserved_after' => $lockedWallet->reservedBalanceMoney()->amount,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Reserve funds from available balance when order is created.
     */
    public function reserve(
        Wallet $wallet,
        Money $amount,
        string $referenceType,
        string $referenceId,
        ?array $metadata = null
    ): WalletTransaction {
        if (! $amount->isPositive()) {
            throw new InvalidWalletOperationException('Reservation amount must be strictly positive.');
        }

        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId, $metadata) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::query()->where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $currentAvailable = $lockedWallet->availableBalanceMoney();

            if ($currentAvailable->isLessThan($amount)) {
                throw new InsufficientFundsException($amount, $currentAvailable);
            }

            $newAvailable = $currentAvailable->subtract($amount);
            $newReserved = $lockedWallet->reservedBalanceMoney()->add($amount);

            $lockedWallet->update([
                'available_balance' => $newAvailable->amount,
                'reserved_balance' => $newReserved->amount,
            ]);

            return WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'type' => WalletTransactionType::RESERVE,
                'amount' => $amount->amount,
                'currency' => $amount->currency,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'balance_available_after' => $newAvailable->amount,
                'balance_reserved_after' => $newReserved->amount,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Release previously reserved funds back to available balance upon confirmed order failure.
     */
    public function release(
        Wallet $wallet,
        Money $amount,
        string $referenceType,
        string $referenceId,
        ?array $metadata = null
    ): WalletTransaction {
        if (! $amount->isPositive()) {
            throw new InvalidWalletOperationException('Release amount must be strictly positive.');
        }

        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId, $metadata) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::query()->where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $currentReserved = $lockedWallet->reservedBalanceMoney();

            if ($currentReserved->isLessThan($amount)) {
                throw new InvalidWalletOperationException(
                    "Cannot release [{$amount->amount}]: exceeds currently reserved balance [{$currentReserved->amount}]."
                );
            }

            $newReserved = $currentReserved->subtract($amount);
            $newAvailable = $lockedWallet->availableBalanceMoney()->add($amount);

            $lockedWallet->update([
                'available_balance' => $newAvailable->amount,
                'reserved_balance' => $newReserved->amount,
            ]);

            return WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'type' => WalletTransactionType::RELEASE,
                'amount' => $amount->amount,
                'currency' => $amount->currency,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'balance_available_after' => $newAvailable->amount,
                'balance_reserved_after' => $newReserved->amount,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Settle previously reserved funds upon successful order fulfillment.
     */
    public function settle(
        Wallet $wallet,
        Money $amount,
        string $referenceType,
        string $referenceId,
        ?array $metadata = null
    ): WalletTransaction {
        if (! $amount->isPositive()) {
            throw new InvalidWalletOperationException('Settle amount must be strictly positive.');
        }

        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId, $metadata) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::query()->where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $currentReserved = $lockedWallet->reservedBalanceMoney();

            if ($currentReserved->isLessThan($amount)) {
                throw new InvalidWalletOperationException(
                    "Cannot settle [{$amount->amount}]: exceeds currently reserved balance [{$currentReserved->amount}]."
                );
            }

            $newReserved = $currentReserved->subtract($amount);

            $lockedWallet->update([
                'reserved_balance' => $newReserved->amount,
            ]);

            return WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'type' => WalletTransactionType::DEBIT,
                'amount' => $amount->amount,
                'currency' => $amount->currency,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'balance_available_after' => $lockedWallet->availableBalanceMoney()->amount,
                'balance_reserved_after' => $newReserved->amount,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Refund an order directly back to available balance.
     */
    public function refund(
        Wallet $wallet,
        Money $amount,
        string $referenceType,
        string $referenceId,
        ?array $metadata = null
    ): WalletTransaction {
        if (! $amount->isPositive()) {
            throw new InvalidWalletOperationException('Refund amount must be strictly positive.');
        }

        return DB::transaction(function () use ($wallet, $amount, $referenceType, $referenceId, $metadata) {
            /** @var Wallet $lockedWallet */
            $lockedWallet = Wallet::query()->where('id', $wallet->id)->lockForUpdate()->firstOrFail();

            $newAvailable = $lockedWallet->availableBalanceMoney()->add($amount);

            $lockedWallet->update([
                'available_balance' => $newAvailable->amount,
            ]);

            return WalletTransaction::create([
                'wallet_id' => $lockedWallet->id,
                'type' => WalletTransactionType::REFUND,
                'amount' => $amount->amount,
                'currency' => $amount->currency,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'balance_available_after' => $newAvailable->amount,
                'balance_reserved_after' => $lockedWallet->reservedBalanceMoney()->amount,
                'metadata' => $metadata,
                'created_at' => now(),
            ]);
        });
    }
}
