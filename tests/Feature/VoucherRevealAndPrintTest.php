<?php

declare(strict_types=1);

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Fulfillment\Enums\RevealAction;
use App\Domain\Fulfillment\Models\VoucherCode;
use App\Domain\Merchants\Enums\MerchantUserRole;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->merchant = Merchant::factory()->create(['name' => 'متجر التجربة', 'is_demo' => true]);
    $this->user = MerchantUser::factory()->create([
        'merchant_id' => $this->merchant->id,
        'role' => MerchantUserRole::OWNER,
        'password' => Hash::make('secret123'),
    ]);

    $this->wallet = Wallet::factory()->create([
        'merchant_id' => $this->merchant->id,
        'available_balance' => '5000.000000',
        'reserved_balance' => '0.000000',
        'currency' => 'EGP',
    ]);

    $this->category = Category::factory()->create(['slug' => 'cards']);
    $this->product = Product::factory()->create([
        'category_id' => $this->category->id,
        'product_type' => ProductType::VOUCHER,
        'active' => true,
    ]);

    $this->order = Order::factory()->create([
        'merchant_id' => $this->merchant->id,
        'merchant_user_id' => $this->user->id,
        'product_id' => $this->product->id,
        'status' => OrderStatus::SUCCESS,
        'product_type' => ProductType::VOUCHER,
        'merchant_cost' => '100.000000',
        'currency' => 'EGP',
        'is_demo' => true,
    ]);

    $this->voucher = VoucherCode::create([
        'order_id' => $this->order->id,
        'code_encrypted' => 'SECRET-VOUCHER-CODE-1234',
        'serial_encrypted' => 'SN-999888777',
        'revealed_at' => null,
        'first_revealed_by' => null,
    ]);
});

test('first reveal succeeds without password, marks revealed and logs action', function () {
    $response = $this->actingAs($this->user, 'merchant')
        ->postJson(route('merchant.orders.voucher.reveal', $this->order->id), []);

    $response->assertOk()
        ->assertJson([
            'success' => true,
            'code' => 'SECRET-VOUCHER-CODE-1234',
            'serial' => 'SN-999888777',
            'action' => 'first_reveal',
            'is_re_reveal' => false,
        ]);

    $this->voucher->refresh();
    expect($this->voucher->isRevealed())->toBeTrue()
        ->and($this->voucher->first_revealed_by)->toBe($this->user->id);

    $this->assertDatabaseHas('code_reveal_logs', [
        'order_id' => $this->order->id,
        'merchant_user_id' => $this->user->id,
        'action' => RevealAction::FIRST_REVEAL->value,
    ]);
});

test('order details show endpoint returns masked code once revealed', function () {
    $this->voucher->update([
        'revealed_at' => now(),
        'first_revealed_by' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user, 'merchant')
        ->getJson(route('merchant.orders.show', $this->order->id));

    $response->assertOk()
        ->assertJsonPath('order.voucher.is_revealed', true)
        ->assertJsonPath('order.voucher.masked_code', '••••-••••-••••');

    // Make sure secret plaintext is NOT in JSON
    expect(str_contains($response->getContent(), 'SECRET-VOUCHER-CODE-1234'))->toBeFalse();
});

test('re-reveal requires valid user password', function () {
    $this->voucher->update([
        'revealed_at' => now()->subHour(),
        'first_revealed_by' => $this->user->id,
    ]);

    // Attempt without password
    $failResponse1 = $this->actingAs($this->user, 'merchant')
        ->postJson(route('merchant.orders.voucher.reveal', $this->order->id), []);

    $failResponse1->assertStatus(422)
        ->assertJsonValidationErrors(['password']);

    // Attempt with incorrect password
    $failResponse2 = $this->actingAs($this->user, 'merchant')
        ->postJson(route('merchant.orders.voucher.reveal', $this->order->id), [
            'password' => 'wrongpassword',
        ]);

    $failResponse2->assertStatus(422)
        ->assertJsonValidationErrors(['password']);

    // Attempt with correct password
    $successResponse = $this->actingAs($this->user, 'merchant')
        ->postJson(route('merchant.orders.voucher.reveal', $this->order->id), [
            'password' => 'secret123',
        ]);

    $successResponse->assertOk()
        ->assertJson([
            'success' => true,
            'code' => 'SECRET-VOUCHER-CODE-1234',
            'action' => 're_reveal',
            'is_re_reveal' => true,
        ]);

    $this->assertDatabaseHas('code_reveal_logs', [
        'order_id' => $this->order->id,
        'merchant_user_id' => $this->user->id,
        'action' => RevealAction::RE_REVEAL->value,
    ]);
});

test('merchant cannot reveal voucher of another merchant', function () {
    $otherMerchant = Merchant::factory()->create();
    $otherUser = MerchantUser::factory()->create([
        'merchant_id' => $otherMerchant->id,
        'role' => MerchantUserRole::OWNER,
    ]);

    $response = $this->actingAs($otherUser, 'merchant')
        ->postJson(route('merchant.orders.voucher.reveal', $this->order->id), []);

    $response->assertStatus(403);
});

test('cannot reveal voucher for pending or failed order', function () {
    $this->order->update(['status' => OrderStatus::PROCESSING]);

    $response = $this->actingAs($this->user, 'merchant')
        ->postJson(route('merchant.orders.voucher.reveal', $this->order->id), []);

    $response->assertStatus(400);
});

test('audit endpoint records copy action', function () {
    $response = $this->actingAs($this->user, 'merchant')
        ->postJson(route('merchant.orders.voucher.audit', $this->order->id), [
            'action' => 'copy',
        ]);

    $response->assertOk()
        ->assertJson(['success' => true, 'action' => 'copy']);

    $this->assertDatabaseHas('code_reveal_logs', [
        'order_id' => $this->order->id,
        'merchant_user_id' => $this->user->id,
        'action' => 'copy',
    ]);
});

test('receipt endpoint returns 58mm thermal receipt data and records print audit', function () {
    $response = $this->actingAs($this->user, 'merchant')
        ->getJson(route('merchant.orders.receipt', $this->order->id));

    $response->assertOk()
        ->assertJsonStructure([
            'receipt' => [
                'store_name',
                'order_number',
                'product_name',
                'amount',
                'currency',
                'created_at',
                'is_demo',
                'product_type',
            ],
        ]);

    $this->assertDatabaseHas('code_reveal_logs', [
        'order_id' => $this->order->id,
        'merchant_user_id' => $this->user->id,
        'action' => 'print',
    ]);

    // Second receipt fetch records reprint
    $this->actingAs($this->user, 'merchant')
        ->getJson(route('merchant.orders.receipt', $this->order->id));

    $this->assertDatabaseHas('code_reveal_logs', [
        'order_id' => $this->order->id,
        'merchant_user_id' => $this->user->id,
        'action' => 'reprint',
    ]);
});
