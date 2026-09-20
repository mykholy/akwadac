<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Brand;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Orders\Jobs\ProcessOrderJob;
use App\Domain\Orders\Jobs\ReconcileOrderJob;
use App\Domain\Orders\Models\Order;
use App\Domain\Orders\Services\OrderCreationService;
use App\Domain\Orders\Services\OrderProcessingService;
use App\Domain\Orders\Services\OrderReconciliationService;
use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\DemoScenario;
use App\Domain\Providers\Enums\ProviderAttemptStatus;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderHealthMetric;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OrderProcessingAndReconciliationTest extends TestCase
{
    use RefreshDatabase;

    protected Merchant $merchant;

    protected MerchantUser $merchantUser;

    protected Wallet $wallet;

    protected Product $cardProduct;

    protected Product $topupProduct;

    protected Provider $providerA;

    protected Provider $providerB;

    protected ProviderProduct $providerProductA;

    protected ProviderProduct $providerProductB;

    protected OrderProcessingService $processingService;

    protected OrderReconciliationService $reconciliationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->processingService = app(OrderProcessingService::class);
        $this->reconciliationService = app(OrderReconciliationService::class);

        $this->merchant = Merchant::factory()->create([
            'name' => 'متجر المستقبل للتجارة',
            'phone' => '01012345678',
            'status' => MerchantStatus::ACTIVE,
            'is_demo' => true,
        ]);

        $this->merchantUser = MerchantUser::factory()->create([
            'merchant_id' => $this->merchant->id,
            'name' => 'أحمد التاجر',
            'phone' => '01122334455',
            'role' => 'owner',
        ]);

        $this->wallet = Wallet::create([
            'merchant_id' => $this->merchant->id,
            'available_balance' => '10000.000000',
            'reserved_balance' => '0.000000',
            'currency' => 'EGP',
        ]);

        $category = Category::factory()->create(['name_ar' => 'ألعاب']);
        $brand = Brand::factory()->create(['name' => 'بلايستيشن']);

        $this->cardProduct = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name_ar' => 'بطاقة بلايستيشن 500 جنيه',
            'product_type' => ProductType::VOUCHER,
            'face_value' => '500.000000',
            'active' => true,
        ]);

        $this->topupProduct = Product::factory()->create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name_ar' => 'شحن ببجي 60 شدة',
            'product_type' => ProductType::DIRECT_TOPUP,
            'face_value' => '45.000000',
            'active' => true,
        ]);

        // Provider A (Cheaper by default)
        $this->providerA = Provider::factory()->create([
            'name' => 'Demo Supplier Alpha',
            'code' => 'DEMO_A',
            'environment' => ProviderEnvironment::DEMO,
            'active' => true,
            'manual_priority' => 10,
        ]);
        ProviderHealthMetric::create([
            'provider_id' => $this->providerA->id,
            'success_rate_rolling' => '0.99000',
            'latency_ms_p50' => 120,
            'latency_ms_p95' => 250,
            'balance_snapshot' => '100000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);
        $this->providerProductA = ProviderProduct::factory()->create([
            'provider_id' => $this->providerA->id,
            'product_id' => $this->cardProduct->id,
            'provider_sku' => 'SKU_CARD_A',
            'provider_cost' => '480.000000',
            'available' => true,
            'provider_metadata' => ['scenario' => 'NORMAL_SUCCESS'],
        ]);

        // Provider B (Fallback candidate)
        $this->providerB = Provider::factory()->create([
            'name' => 'Demo Supplier Beta',
            'code' => 'DEMO_B',
            'environment' => ProviderEnvironment::DEMO,
            'active' => true,
            'manual_priority' => 10,
        ]);
        ProviderHealthMetric::create([
            'provider_id' => $this->providerB->id,
            'success_rate_rolling' => '0.98000',
            'latency_ms_p50' => 140,
            'latency_ms_p95' => 300,
            'balance_snapshot' => '80000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);
        $this->providerProductB = ProviderProduct::factory()->create([
            'provider_id' => $this->providerB->id,
            'product_id' => $this->cardProduct->id,
            'provider_sku' => 'SKU_CARD_B',
            'provider_cost' => '490.000000',
            'available' => true,
            'provider_metadata' => ['scenario' => 'NORMAL_SUCCESS'],
        ]);
    }

    public function test_voucher_purchase_success_settles_wallet_and_creates_voucher(): void
    {
        Queue::fake([ProcessOrderJob::class]);

        $creationService = app(OrderCreationService::class);
        $order = $creationService->createOrder(
            merchant: $this->merchant,
            user: $this->merchantUser,
            product: $this->cardProduct,
            idempotencyKey: 'idem_test_success_voucher',
            payload: []
        );

        $this->assertEquals(OrderStatus::BALANCE_RESERVED, $order->status);

        // Process order
        $this->processingService->process($order);

        $order->refresh();
        $this->assertEquals(OrderStatus::SUCCESS, $order->status);
        $this->assertNotNull($order->provider_reference);
        $this->assertNotNull($order->completed_at);

        // Verify voucher created
        $this->assertNotNull($order->voucherCode);
        $this->assertStringContainsString('DEMO', $order->voucherCode->code_encrypted);

        // Verify wallet settled (reserved = 0, balance reduced by order cost)
        $this->wallet->refresh();
        $expectedRemaining = Money::of('10000.000000', 'EGP')->subtract($order->costMoney())->amount;
        $this->assertEquals($expectedRemaining, $this->wallet->totalBalanceMoney()->amount);
        $this->assertEquals($expectedRemaining, $this->wallet->available_balance);
        $this->assertEquals('0.000000', $this->wallet->reserved_balance);
    }

    public function test_direct_topup_purchase_success_settles_wallet_without_voucher(): void
    {
        Queue::fake([ProcessOrderJob::class]);

        // Map topup product to Provider A
        ProviderProduct::factory()->create([
            'provider_id' => $this->providerA->id,
            'product_id' => $this->topupProduct->id,
            'provider_sku' => 'SKU_TOPUP_A',
            'provider_cost' => '42.000000',
            'available' => true,
            'provider_metadata' => ['scenario' => 'NORMAL_SUCCESS'],
        ]);

        $creationService = app(OrderCreationService::class);
        $order = $creationService->createOrder(
            merchant: $this->merchant,
            user: $this->merchantUser,
            product: $this->topupProduct,
            payload: ['player_id' => '123456789'],
            idempotencyKey: 'idem_test_topup_success'
        );

        $this->processingService->process($order);

        $order->refresh();
        $this->assertEquals(OrderStatus::SUCCESS, $order->status);
        $this->assertNull($order->voucherCode);
        $this->assertNotNull($order->provider_reference);
    }

    public function test_provider_out_of_stock_fails_over_to_next_candidate(): void
    {
        Queue::fake([ProcessOrderJob::class]);

        // Configure Provider A with OUT_OF_STOCK
        $this->providerProductA->update([
            'provider_metadata' => ['scenario' => DemoScenario::OUT_OF_STOCK->value],
        ]);

        $creationService = app(OrderCreationService::class);
        $order = $creationService->createOrder(
            merchant: $this->merchant,
            user: $this->merchantUser,
            product: $this->cardProduct,
            payload: [],
            idempotencyKey: 'idem_test_failover'
        );

        $this->processingService->process($order);

        $order->refresh();
        $this->assertEquals(OrderStatus::SUCCESS, $order->status);

        // Must have attempted Provider A first (failed), then Provider B (succeeded)
        $attempts = $order->providerAttempts()->get();
        $this->assertCount(2, $attempts);

        $this->assertEquals($this->providerA->id, $attempts[0]->provider_id);
        $this->assertEquals(ProviderAttemptStatus::FAILED, $attempts[0]->status);
        $this->assertEquals('ERR_OUT_OF_STOCK', $attempts[0]->error_code);

        $this->assertEquals($this->providerB->id, $attempts[1]->provider_id);
        $this->assertEquals(ProviderAttemptStatus::SUCCESS, $attempts[1]->status);
    }

    public function test_timeout_sets_status_to_unknown_and_disallows_immediate_retry(): void
    {
        Queue::fake([ProcessOrderJob::class, ReconcileOrderJob::class]);

        // Configure Provider A with TIMEOUT_UNKNOWN
        $this->providerProductA->update([
            'provider_metadata' => ['scenario' => DemoScenario::TIMEOUT_UNKNOWN->value],
        ]);

        $creationService = app(OrderCreationService::class);
        $order = $creationService->createOrder(
            merchant: $this->merchant,
            user: $this->merchantUser,
            product: $this->cardProduct,
            payload: [],
            idempotencyKey: 'idem_test_timeout'
        );

        $this->processingService->process($order);

        $order->refresh();
        $this->assertEquals(OrderStatus::UNKNOWN, $order->status);

        // Strictly only 1 attempt allowed — no failover on timeout!
        $attempts = $order->providerAttempts()->get();
        $this->assertCount(1, $attempts);
        $this->assertEquals(ProviderAttemptStatus::UNKNOWN, $attempts[0]->status);

        // Wallet reservation must remain in reserved balance (neither settled nor released)
        $this->wallet->refresh();
        $expectedAvailable = Money::of('10000.000000', 'EGP')->subtract($order->costMoney())->amount;
        $this->assertEquals('10000.000000', $this->wallet->totalBalanceMoney()->amount);
        $this->assertEquals($expectedAvailable, $this->wallet->available_balance);
        $this->assertEquals($order->merchant_cost, $this->wallet->reserved_balance);

        // ReconcileOrderJob was dispatched
        Queue::assertPushed(ReconcileOrderJob::class);
    }

    public function test_reconciliation_of_unknown_order_confirms_success_and_settles(): void
    {
        Queue::fake([ProcessOrderJob::class, ReconcileOrderJob::class]);

        $this->providerProductA->update([
            'provider_metadata' => ['scenario' => DemoScenario::TIMEOUT_UNKNOWN->value],
        ]);

        $creationService = app(OrderCreationService::class);
        $order = $creationService->createOrder(
            merchant: $this->merchant,
            user: $this->merchantUser,
            product: $this->cardProduct,
            payload: [],
            idempotencyKey: 'idem_test_recon'
        );

        $this->processingService->process($order);
        $order->refresh();
        $this->assertEquals(OrderStatus::UNKNOWN, $order->status);

        // Run reconciliation
        $this->reconciliationService->reconcile($order);

        $order->refresh();
        $this->assertEquals(OrderStatus::SUCCESS, $order->status);
        $this->assertNotNull($order->voucherCode);

        // Wallet must be settled
        $this->wallet->refresh();
        $expectedRemaining = Money::of('10000.000000', 'EGP')->subtract($order->costMoney())->amount;
        $this->assertEquals($expectedRemaining, $this->wallet->totalBalanceMoney()->amount);
        $this->assertEquals($expectedRemaining, $this->wallet->available_balance);
        $this->assertEquals('0.000000', $this->wallet->reserved_balance);
    }

    public function test_all_providers_failing_releases_reservation_and_marks_refunded(): void
    {
        Queue::fake([ProcessOrderJob::class]);

        $this->providerProductA->update([
            'provider_metadata' => ['scenario' => DemoScenario::CONFIRMED_FAILURE->value],
        ]);
        $this->providerProductB->update([
            'provider_metadata' => ['scenario' => DemoScenario::CONFIRMED_FAILURE->value],
        ]);

        $creationService = app(OrderCreationService::class);
        $order = $creationService->createOrder(
            merchant: $this->merchant,
            user: $this->merchantUser,
            product: $this->cardProduct,
            payload: [],
            idempotencyKey: 'idem_test_all_fail'
        );

        $this->processingService->process($order);

        $order->refresh();
        $this->assertEquals(OrderStatus::REFUNDED, $order->status);

        // Wallet must have reserved released back to available balance
        $this->wallet->refresh();
        $this->assertEquals('10000.000000', $this->wallet->totalBalanceMoney()->amount);
        $this->assertEquals('10000.000000', $this->wallet->available_balance);
        $this->assertEquals('0.000000', $this->wallet->reserved_balance);
    }
}
