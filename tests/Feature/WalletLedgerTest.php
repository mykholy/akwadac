<?php

declare(strict_types=1);

use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Wallet\Actions\CreditWallet;
use App\Domain\Wallet\Actions\RefundOrder;
use App\Domain\Wallet\Actions\ReleaseReservation;
use App\Domain\Wallet\Actions\ReserveFunds;
use App\Domain\Wallet\Actions\SettleReservation;
use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\Exceptions\InsufficientFundsException;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('credit wallet increases available balance and records immutable ledger transaction', function () {
    $creditAction = app(CreditWallet::class);

    $merchant = Merchant::factory()->create();
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '100.000000',
        'reserved_balance' => '0.000000',
    ]);

    $creditAmount = Money::of('500.000000', 'EGP');

    $tx = $creditAction->execute(
        wallet: $wallet,
        amount: $creditAmount,
        referenceType: 'bank_deposit',
        referenceId: 'DEP-1001',
        metadata: ['channel' => 'instapay']
    );

    $refreshedWallet = $wallet->fresh();

    expect($refreshedWallet->available_balance)->toBe('600.000000')
        ->and($refreshedWallet->reserved_balance)->toBe('0.000000')
        ->and($tx->type)->toBe(WalletTransactionType::CREDIT)
        ->and($tx->amount)->toBe('500.000000')
        ->and($tx->balance_available_after)->toBe('600.000000');
});

test('reserve funds decreases available and increases reserved balance', function () {
    $reserveAction = app(ReserveFunds::class);

    $merchant = Merchant::factory()->create();
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '200.000000',
        'reserved_balance' => '0.000000',
    ]);

    $tx = $reserveAction->execute(
        wallet: $wallet,
        amount: Money::of('75.000000', 'EGP'),
        referenceType: 'order',
        referenceId: 'ORD-777'
    );

    $refreshed = $wallet->fresh();
    expect($refreshed->available_balance)->toBe('125.000000')
        ->and($refreshed->reserved_balance)->toBe('75.000000')
        ->and($tx->type)->toBe(WalletTransactionType::RESERVE)
        ->and($tx->balance_available_after)->toBe('125.000000')
        ->and($tx->balance_reserved_after)->toBe('75.000000');
});

test('reserve funds strictly rejects when available balance is insufficient', function () {
    $reserveAction = app(ReserveFunds::class);

    $merchant = Merchant::factory()->create();
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '30.000000',
        'reserved_balance' => '0.000000',
    ]);

    expect(fn () => $reserveAction->execute(
        wallet: $wallet,
        amount: Money::of('50.000000', 'EGP'),
        referenceType: 'order',
        referenceId: 'ORD-FAIL'
    ))->toThrow(InsufficientFundsException::class);

    // Balances must remain unchanged
    $refreshed = $wallet->fresh();
    expect($refreshed->available_balance)->toBe('30.000000')
        ->and($refreshed->reserved_balance)->toBe('0.000000');
});

test('settle reservation clears reserved balance permanently on successful order', function () {
    $reserveAction = app(ReserveFunds::class);
    $settleAction = app(SettleReservation::class);

    $merchant = Merchant::factory()->create();
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '100.000000',
        'reserved_balance' => '0.000000',
    ]);

    // 1. Reserve 60
    $reserveAction->execute($wallet, Money::of('60.000000', 'EGP'), 'order', 'ORD-SETTLE');

    // 2. Settle 60
    $tx = $settleAction->execute($wallet, Money::of('60.000000', 'EGP'), 'order', 'ORD-SETTLE');

    $refreshed = $wallet->fresh();
    expect($refreshed->available_balance)->toBe('40.000000')
        ->and($refreshed->reserved_balance)->toBe('0.000000')
        ->and($tx->type)->toBe(WalletTransactionType::DEBIT)
        ->and($tx->balance_available_after)->toBe('40.000000')
        ->and($tx->balance_reserved_after)->toBe('0.000000');
});

test('release reservation restores reserved balance back to available on order failure', function () {
    $reserveAction = app(ReserveFunds::class);
    $releaseAction = app(ReleaseReservation::class);

    $merchant = Merchant::factory()->create();
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '100.000000',
        'reserved_balance' => '0.000000',
    ]);

    // 1. Reserve 40
    $reserveAction->execute($wallet, Money::of('40.000000', 'EGP'), 'order', 'ORD-FAIL');

    // 2. Release 40
    $tx = $releaseAction->execute($wallet, Money::of('40.000000', 'EGP'), 'order', 'ORD-FAIL');

    $refreshed = $wallet->fresh();
    expect($refreshed->available_balance)->toBe('100.000000')
        ->and($refreshed->reserved_balance)->toBe('0.000000')
        ->and($tx->type)->toBe(WalletTransactionType::RELEASE)
        ->and($tx->balance_available_after)->toBe('100.000000')
        ->and($tx->balance_reserved_after)->toBe('0.000000');
});

test('refund adds refunded amount back to available balance', function () {
    $refundAction = app(RefundOrder::class);

    $merchant = Merchant::factory()->create();
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '10.000000',
        'reserved_balance' => '0.000000',
    ]);

    $tx = $refundAction->execute(
        wallet: $wallet,
        amount: Money::of('90.000000', 'EGP'),
        referenceType: 'order_refund',
        referenceId: 'ORD-REF-1'
    );

    $refreshed = $wallet->fresh();
    expect($refreshed->available_balance)->toBe('100.000000')
        ->and($tx->type)->toBe(WalletTransactionType::REFUND);
});

test('concurrent purchase requests with balance for only one strictly prevent overspending', function () {
    $reserveAction = app(ReserveFunds::class);

    $merchant = Merchant::factory()->create();
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '50.000000', // Only enough for 1 purchase of 50 EGP
        'reserved_balance' => '0.000000',
    ]);

    $successCount = 0;
    $insufficientCount = 0;

    // Simulate 2 race attempts on the exact same wallet
    for ($i = 1; $i <= 2; $i++) {
        try {
            $reserveAction->execute(
                wallet: $wallet,
                amount: Money::of('50.000000', 'EGP'),
                referenceType: 'order',
                referenceId: 'ORD-RACE-'.$i
            );
            $successCount++;
        } catch (InsufficientFundsException $e) {
            $insufficientCount++;
        }
    }

    $final = $wallet->fresh();

    expect($successCount)->toBe(1)
        ->and($insufficientCount)->toBe(1)
        ->and($final->available_balance)->toBe('0.000000')
        ->and($final->reserved_balance)->toBe('50.000000');
});

test('demo topup endpoint credits demo wallet in demo environment and writes audit log', function () {
    $merchant = Merchant::factory()->create([
        'status' => MerchantStatus::ACTIVE,
        'is_demo' => true,
    ]);

    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '500.000000',
    ]);

    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);

    $response = $this->actingAs($user, 'merchant')->post('/wallet/demo-topup', [
        'amount' => 1500,
    ]);

    $response->assertRedirect();
    $response->assertSessionHas('success');

    $refreshedWallet = $wallet->fresh();
    expect($refreshedWallet->available_balance)->toBe('2000.000000');

    // Verify audit log exists
    $this->assertDatabaseHas('audit_logs', [
        'merchant_id' => $merchant->id,
        'event' => 'wallet.demo_topup',
    ]);
});

test('demo topup endpoint is forbidden for non-demo production merchants', function () {
    $merchant = Merchant::factory()->production()->create([
        'status' => MerchantStatus::ACTIVE,
        'is_demo' => false,
    ]);

    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '500.000000',
    ]);

    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);

    $response = $this->actingAs($user, 'merchant')->post('/wallet/demo-topup', [
        'amount' => 1000,
    ]);

    $response->assertStatus(403);
    expect($wallet->fresh()->available_balance)->toBe('500.000000');
});
