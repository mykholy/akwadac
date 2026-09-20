<?php

declare(strict_types=1);

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Jobs\ProcessOrderJob;
use App\Domain\Orders\Models\Order;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('merchant can create a voucher order which reserves exact funds from wallet', function () {
    Queue::fake([ProcessOrderJob::class]);

    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '500.000000',
        'reserved_balance' => '0.000000',
    ]);

    $category = Category::factory()->create();
    $product = Product::factory()->voucher()->create([
        'category_id' => $category->id,
        'name_ar' => 'بطاقة ببجي 60 شدة',
        'face_value' => '45.000000',
    ]);

    $provider = Provider::factory()->create(['active' => true]);
    ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product->id,
        'provider_cost' => '40.000000',
        'available' => true,
    ]);

    $idempotencyKey = (string) Str::uuid();

    $response = $this->actingAs($user, 'merchant')->post('/orders', [
        'product_id' => $product->id,
        'idempotency_key' => $idempotencyKey,
    ]);

    $order = Order::where('idempotency_key', $idempotencyKey)->first();
    expect($order)->not->toBeNull()
        ->and($order->status)->toBe(OrderStatus::BALANCE_RESERVED)
        ->and($order->merchant_cost)->not->toBeNull();

    $response->assertRedirect(route('merchant.orders.show', $order->id));

    // Verify wallet reservation
    $refreshedWallet = $wallet->fresh();
    expect($refreshedWallet->reserved_balance)->toBe($order->merchant_cost)
        ->and(bcadd($refreshedWallet->available_balance, $refreshedWallet->reserved_balance, 6))->toBe('500.000000');

    // Verify status history
    expect($order->statusHistory()->count())->toBe(1)
        ->and($order->statusHistory->first()->to_status)->toBe(OrderStatus::BALANCE_RESERVED);

    // Verify audit log
    $this->assertDatabaseHas('audit_logs', [
        'merchant_id' => $merchant->id,
        'event' => 'order.created',
    ]);
});

test('merchant can create a direct topup order validating player id', function () {
    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);
    Wallet::factory()->create(['merchant_id' => $merchant->id, 'available_balance' => '1000.000000']);

    $product = Product::factory()->directTopup()->create(['name_ar' => 'فري فاير شحن فوري']);
    $provider = Provider::factory()->create(['active' => true]);
    ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product->id,
        'provider_cost' => '50.000000',
        'available' => true,
    ]);

    // Missing player_id should fail validation
    $badResponse = $this->actingAs($user, 'merchant')->post('/orders', [
        'product_id' => $product->id,
        'player_id' => '',
    ]);
    $badResponse->assertSessionHasErrors('player_id');

    // Valid player_id succeeds
    $goodResponse = $this->actingAs($user, 'merchant')->post('/orders', [
        'product_id' => $product->id,
        'player_id' => '1234567890',
    ]);

    $order = Order::where('product_id', $product->id)->first();
    expect($order)->not->toBeNull()
        ->and($order->input_payload['player_id'])->toBe('1234567890');
});

test('idempotency strictly prevents duplicate order creation and duplicate wallet deduction', function () {
    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '200.000000',
        'reserved_balance' => '0.000000',
    ]);

    $product = Product::factory()->voucher()->create();
    $provider = Provider::factory()->create(['active' => true]);
    ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product->id,
        'provider_cost' => '40.000000',
        'available' => true,
    ]);

    $sharedKey = 'idemp_'.(string) Str::uuid();

    // 1st call
    $response1 = $this->actingAs($user, 'merchant')->postJson('/orders', [
        'product_id' => $product->id,
        'idempotency_key' => $sharedKey,
    ]);
    $response1->assertStatus(201);
    $order1Id = $response1->json('order.id');

    $walletAfterFirst = $wallet->fresh();
    $reservedAfterFirst = $walletAfterFirst->reserved_balance;
    $availableAfterFirst = $walletAfterFirst->available_balance;

    // 2nd call with exact same idempotency key (simulating double-click or network retry)
    $response2 = $this->actingAs($user, 'merchant')->postJson('/orders', [
        'product_id' => $product->id,
        'idempotency_key' => $sharedKey,
    ]);
    $response2->assertStatus(200);
    $order2Id = $response2->json('order.id');

    // Both calls must return the identical order
    expect($order1Id)->toBe($order2Id);

    // Only 1 order row should exist in database
    expect(Order::where('idempotency_key', $sharedKey)->count())->toBe(1);

    // Wallet balances must remain identical to after the first call (NO duplicate reservation)
    $walletAfterSecond = $wallet->fresh();
    expect($walletAfterSecond->reserved_balance)->toBe($reservedAfterFirst)
        ->and($walletAfterSecond->available_balance)->toBe($availableAfterFirst);
});

test('order creation fails cleanly when merchant has insufficient balance', function () {
    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);
    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '10.000000', // Only 10 EGP
        'reserved_balance' => '0.000000',
    ]);

    $product = Product::factory()->voucher()->create();
    $provider = Provider::factory()->create(['active' => true]);
    ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product->id,
        'provider_cost' => '80.000000', // Cost is 80+ EGP
        'available' => true,
    ]);

    $response = $this->actingAs($user, 'merchant')->postJson('/orders', [
        'product_id' => $product->id,
        'idempotency_key' => (string) Str::uuid(),
    ]);

    $response->assertStatus(422);

    // Wallet balance untouched
    $refreshedWallet = $wallet->fresh();
    expect($refreshedWallet->available_balance)->toBe('10.000000')
        ->and($refreshedWallet->reserved_balance)->toBe('0.000000');

    // No order created
    expect(Order::count())->toBe(0);
});

test('merchant cannot view orders belonging to another merchant', function () {
    $merchantA = Merchant::factory()->create();
    $userA = MerchantUser::factory()->create(['merchant_id' => $merchantA->id]);

    $merchantB = Merchant::factory()->create();
    $userB = MerchantUser::factory()->create(['merchant_id' => $merchantB->id]);

    $orderB = Order::factory()->create(['merchant_id' => $merchantB->id]);

    $response = $this->actingAs($userA, 'merchant')->get('/orders/'.$orderB->id);
    $response->assertStatus(403);
});

test('orders index filters by status and searches by order number', function () {
    $merchant = Merchant::factory()->create();
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);

    $order1 = Order::factory()->create([
        'merchant_id' => $merchant->id,
        'order_number' => 'ORD-111111-AAA',
        'status' => OrderStatus::SUCCESS,
    ]);
    $order2 = Order::factory()->create([
        'merchant_id' => $merchant->id,
        'order_number' => 'ORD-222222-BBB',
        'status' => OrderStatus::FAILED,
    ]);

    // Filter by status SUCCESS
    $successResponse = $this->actingAs($user, 'merchant')->get('/orders?status=SUCCESS');
    $successResponse->assertStatus(200);
    $successResponse->assertInertia(fn (Assert $page) => $page
        ->component('Orders/Index')
        ->has('orders.data', 1)
        ->where('orders.data.0.order_number', 'ORD-111111-AAA')
    );

    // Search by order number
    $searchResponse = $this->actingAs($user, 'merchant')->get('/orders?search=222222');
    $searchResponse->assertStatus(200);
    $searchResponse->assertInertia(fn (Assert $page) => $page
        ->component('Orders/Index')
        ->has('orders.data', 1)
        ->where('orders.data.0.order_number', 'ORD-222222-BBB')
    );
});
