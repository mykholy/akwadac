<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Brand;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Fulfillment\Enums\RevealAction;
use App\Domain\Fulfillment\Models\CodeRevealLog;
use App\Domain\Fulfillment\Models\VoucherCode;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Exceptions\InvalidOrderTransitionException;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Services\OrderStateMachine;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Models\WalletTransaction;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('money value object handles precise high-scale arithmetic without float drift', function () {
    $m1 = Money::of('100.123456', 'EGP');
    $m2 = Money::of('50.654321', 'EGP');

    // Addition
    $sum = $m1->add($m2);
    expect($sum->amount)->toBe('150.777777')
        ->and($sum->currency)->toBe('EGP');

    // Subtraction
    $diff = $m1->subtract($m2);
    expect($diff->amount)->toBe('49.469135');

    // Multiply by percentage (e.g. 10% markup)
    $markup = Money::of('100.000000', 'EGP')->percentage('10.000000');
    expect($markup->amount)->toBe('10.000000');

    // Division
    $half = Money::of('100.000000', 'EGP')->divide('2.000000');
    expect($half->amount)->toBe('50.000000');

    // Comparisons
    expect($m1->isGreaterThan($m2))->toBeTrue()
        ->and($m2->isLessThan($m1))->toBeTrue()
        ->and(Money::zero()->isZero())->toBeTrue()
        ->and(Money::of('-5.000000')->isNegative())->toBeTrue()
        ->and(Money::of('5.000000')->isPositive())->toBeTrue();
});

test('money rejects currency mismatch and division by zero', function () {
    $egp = Money::of('100.000000', 'EGP');
    $usd = Money::of('100.000000', 'USD');

    expect(fn () => $egp->add($usd))->toThrow(InvalidArgumentException::class);
    expect(fn () => $egp->divide('0'))->toThrow(InvalidArgumentException::class);
});

test('order state machine allows valid progression from created to success', function () {
    $stateMachine = app(OrderStateMachine::class);

    $merchant = Merchant::factory()->create();
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);
    $product = Product::factory()->create();

    $order = Order::factory()->create([
        'merchant_id' => $merchant->id,
        'merchant_user_id' => $user->id,
        'product_id' => $product->id,
        'status' => OrderStatus::CREATED,
    ]);

    expect($order->status)->toBe(OrderStatus::CREATED);

    // Transition 1: CREATED -> BALANCE_RESERVED
    $stateMachine->transition($order, OrderStatus::BALANCE_RESERVED, 'Funds reserved');
    expect($order->fresh()->status)->toBe(OrderStatus::BALANCE_RESERVED);

    // Transition 2: BALANCE_RESERVED -> ROUTING
    $stateMachine->transition($order, OrderStatus::ROUTING, 'Routing provider');
    expect($order->fresh()->status)->toBe(OrderStatus::ROUTING);

    // Transition 3: ROUTING -> PROCESSING
    $stateMachine->transition($order, OrderStatus::PROCESSING, 'Dispatched to provider A');
    expect($order->fresh()->status)->toBe(OrderStatus::PROCESSING);

    // Transition 4: PROCESSING -> SUCCESS
    $stateMachine->transition($order, OrderStatus::SUCCESS, 'Voucher returned');
    $refreshed = $order->fresh();
    expect($refreshed->status)->toBe(OrderStatus::SUCCESS)
        ->and($refreshed->completed_at)->not->toBeNull();

    // Verify history records
    expect($order->statusHistory()->count())->toBe(4);
});

test('order state machine supports failover routing and unknown reconciliation', function () {
    $stateMachine = app(OrderStateMachine::class);
    $order = Order::factory()->create(['status' => OrderStatus::CREATED]);

    // CREATED -> BALANCE_RESERVED -> ROUTING -> PROCESSING
    $stateMachine->transition($order, OrderStatus::BALANCE_RESERVED);
    $stateMachine->transition($order, OrderStatus::ROUTING);
    $stateMachine->transition($order, OrderStatus::PROCESSING);

    // Failover: PROCESSING -> ROUTING (e.g. Provider A failed, fallback to Provider B)
    $stateMachine->transition($order, OrderStatus::ROUTING, 'Fallback to next provider');
    expect($order->fresh()->status)->toBe(OrderStatus::ROUTING);

    // Re-dispatch: ROUTING -> PROCESSING
    $stateMachine->transition($order, OrderStatus::PROCESSING);

    // Timeout: PROCESSING -> UNKNOWN
    $stateMachine->transition($order, OrderStatus::UNKNOWN, 'Provider timed out after request');
    expect($order->fresh()->status)->toBe(OrderStatus::UNKNOWN);

    // Reconciliation: UNKNOWN -> RECONCILED -> SUCCESS
    $stateMachine->transition($order, OrderStatus::RECONCILED, 'Query confirmed order success');
    $stateMachine->transition($order, OrderStatus::SUCCESS, 'Completed after reconciliation');

    expect($order->fresh()->status)->toBe(OrderStatus::SUCCESS);
});

test('order state machine strictly rejects illegal transitions', function () {
    $stateMachine = app(OrderStateMachine::class);
    $order = Order::factory()->create(['status' => OrderStatus::CREATED]);

    // Illegal: CREATED -> SUCCESS directly without balance reserve or processing
    expect(fn () => $stateMachine->transition($order, OrderStatus::SUCCESS))
        ->toThrow(InvalidOrderTransitionException::class);

    // Move to SUCCESS legally
    $stateMachine->transition($order, OrderStatus::BALANCE_RESERVED);
    $stateMachine->transition($order, OrderStatus::ROUTING);
    $stateMachine->transition($order, OrderStatus::PROCESSING);
    $stateMachine->transition($order, OrderStatus::SUCCESS);

    // Terminal check: SUCCESS cannot transition to FAILED or REFUNDED
    expect(fn () => $stateMachine->transition($order, OrderStatus::FAILED))
        ->toThrow(InvalidOrderTransitionException::class);
});

test('model relationships and database foreign keys work seamlessly', function () {
    $category = Category::factory()->create();
    $brand = Brand::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'brand_id' => $brand->id,
    ]);

    $merchant = Merchant::factory()->create();
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '500.000000',
    ]);

    $provider = Provider::factory()->create();
    $providerProduct = ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product->id,
        'provider_cost' => '90.000000',
    ]);

    $order = Order::factory()->create([
        'merchant_id' => $merchant->id,
        'merchant_user_id' => $user->id,
        'product_id' => $product->id,
        'selected_provider_id' => $provider->id,
    ]);

    $voucher = VoucherCode::factory()->create([
        'order_id' => $order->id,
        'code_encrypted' => 'SECRET-PIN-XYZ-999',
    ]);

    $revealLog = CodeRevealLog::factory()->create([
        'order_id' => $order->id,
        'merchant_user_id' => $user->id,
        'action' => RevealAction::FIRST_REVEAL,
    ]);

    // Verify relations
    expect($merchant->users->first()->id)->toBe($user->id)
        ->and($merchant->wallet->id)->toBe($wallet->id)
        ->and($product->category->id)->toBe($category->id)
        ->and($product->brand->id)->toBe($brand->id)
        ->and($product->providerProducts->first()->id)->toBe($providerProduct->id)
        ->and($order->voucherCode->id)->toBe($voucher->id)
        ->and($order->codeRevealLogs->first()->id)->toBe($revealLog->id);

    // Verify voucher encryption: Decrypted on model, encrypted in raw DB
    expect($voucher->code_encrypted)->toBe('SECRET-PIN-XYZ-999');
    $rawDbCode = DB::table('voucher_codes')->where('id', $voucher->id)->value('code_encrypted');
    expect($rawDbCode)->not->toBe('SECRET-PIN-XYZ-999');
});

test('wallet transaction is strictly append-only and cannot be edited or deleted', function () {
    $wallet = Wallet::factory()->create(['available_balance' => '1000.000000']);
    $tx = WalletTransaction::factory()->create([
        'wallet_id' => $wallet->id,
        'type' => WalletTransactionType::CREDIT,
        'amount' => '250.000000',
    ]);

    expect(fn () => $tx->update(['amount' => '500.000000']))
        ->toThrow(RuntimeException::class, 'Wallet transactions are immutable');

    expect(fn () => $tx->delete())
        ->toThrow(RuntimeException::class, 'Wallet transactions are immutable');
});

test('database check constraints block negative balances on postgresql', function () {
    $merchant = Merchant::factory()->create();

    // Attempting to set negative available balance must violate check_available_balance_non_negative
    expect(function () use ($merchant) {
        DB::table('wallets')->insert([
            'id' => (string) Str::ulid(),
            'merchant_id' => $merchant->id,
            'currency' => 'EGP',
            'available_balance' => -10.00,
            'reserved_balance' => 0.00,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    })->toThrow(QueryException::class);
});
