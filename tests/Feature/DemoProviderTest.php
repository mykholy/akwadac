<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Product;
use App\Domain\Providers\Contracts\ProviderInterface;
use App\Domain\Providers\DataTransferObjects\ProductRequest;
use App\Domain\Providers\DataTransferObjects\PurchaseRequest;
use App\Domain\Providers\Demo\DemoProviderA;
use App\Domain\Providers\Demo\DemoProviderB;
use App\Domain\Providers\Demo\DemoProviderC;
use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\DemoScenario;
use App\Domain\Providers\Enums\ProviderResultStatus;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderHealthMetric;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Providers\Services\ProviderRegistry;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoProviderTest extends TestCase
{
    use RefreshDatabase;

    protected ProviderRegistry $registry;

    protected Provider $providerA;

    protected Product $cardProduct;

    protected Product $topupProduct;

    protected ProviderProduct $providerProductA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->registry = app(ProviderRegistry::class);

        $this->providerA = Provider::factory()->create([
            'name' => 'Demo Supplier Alpha',
            'code' => 'DEMO_A',
            'active' => true,
            'manual_priority' => 10,
        ]);

        ProviderHealthMetric::create([
            'provider_id' => $this->providerA->id,
            'success_rate_rolling' => '0.99500',
            'latency_ms_p50' => 120,
            'latency_ms_p95' => 250,
            'balance_snapshot' => '100000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);

        $b = Provider::factory()->create([
            'name' => 'Demo Supplier Beta',
            'code' => 'DEMO_B',
            'active' => true,
            'manual_priority' => 20,
        ]);

        ProviderHealthMetric::create([
            'provider_id' => $b->id,
            'success_rate_rolling' => '0.98000',
            'latency_ms_p50' => 140,
            'latency_ms_p95' => 300,
            'balance_snapshot' => '85000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);

        $c = Provider::factory()->create([
            'name' => 'Demo Supplier Gamma',
            'code' => 'DEMO_C',
            'active' => true,
            'manual_priority' => 30,
        ]);

        ProviderHealthMetric::create([
            'provider_id' => $c->id,
            'success_rate_rolling' => '0.97000',
            'latency_ms_p50' => 180,
            'latency_ms_p95' => 350,
            'balance_snapshot' => '50000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);

        $this->cardProduct = Product::factory()->create([
            'name_ar' => 'بطاقة بلايستيشن 10 دولار أمريكي',
            'product_type' => ProductType::VOUCHER,
            'face_value' => '500.000000',
            'active' => true,
        ]);

        $this->topupProduct = Product::factory()->create([
            'name_ar' => 'ببجي 60 شدة شحن مباشر',
            'product_type' => ProductType::DIRECT_TOPUP,
            'face_value' => '45.000000',
            'active' => true,
        ]);

        $this->providerProductA = ProviderProduct::factory()->create([
            'provider_id' => $this->providerA->id,
            'product_id' => $this->cardProduct->id,
            'provider_sku' => 'SKU_PSN_10_A',
            'provider_cost' => '480.000000',
            'cost_currency' => 'EGP',
            'available' => true,
            'provider_metadata' => ['scenario' => 'NORMAL_SUCCESS'],
        ]);
    }

    public function test_registry_resolves_all_demo_providers(): void
    {
        $this->assertTrue($this->registry->has('DEMO_A'));
        $this->assertTrue($this->registry->has('DEMO_B'));
        $this->assertTrue($this->registry->has('DEMO_C'));

        $a = $this->registry->get('DEMO_A');
        $b = $this->registry->get('DEMO_B');
        $c = $this->registry->get('DEMO_C');

        $this->assertInstanceOf(DemoProviderA::class, $a);
        $this->assertInstanceOf(DemoProviderB::class, $b);
        $this->assertInstanceOf(DemoProviderC::class, $c);
        $this->assertInstanceOf(ProviderInterface::class, $a);
    }

    public function test_get_balance_returns_normalized_dto(): void
    {
        $provider = $this->registry->get('DEMO_A');
        $balance = $provider->getBalance();

        $this->assertEquals('DEMO_A', $balance->providerCode);
        $this->assertEquals('EGP', $balance->currency);
        $this->assertTrue($balance->available->isPositive());
    }

    public function test_quote_returns_correct_cost_and_availability(): void
    {
        $provider = $this->registry->get('DEMO_A');
        $quote = $provider->quote(new ProductRequest($this->cardProduct->id, 'SKU_PSN_10_A'));

        $this->assertEquals('SKU_PSN_10_A', $quote->providerSku);
        $this->assertTrue($quote->available);
        $this->assertEquals('480.000000', $quote->cost->amount);
    }

    public function test_purchase_normal_success_returns_voucher_code(): void
    {
        $provider = $this->registry->get('DEMO_A');
        $request = new PurchaseRequest(
            orderId: '01h1234567890abcdefghijklm',
            orderNumber: 'ORD-TEST-001',
            productId: $this->cardProduct->id,
            providerSku: 'SKU_PSN_10_A',
            amount: Money::of('480.000000', 'EGP'),
            productType: ProductType::VOUCHER
        );

        $result = $provider->purchase($request);

        $this->assertEquals(ProviderResultStatus::SUCCESS, $result->status);
        $this->assertNotNull($result->providerReference);
        $this->assertStringContainsString('DEMO', $result->voucherCode);
        $this->assertFalse($result->allowsFailover());
    }

    public function test_purchase_out_of_stock_scenario_allows_failover(): void
    {
        $this->providerProductA->update([
            'provider_metadata' => ['scenario' => DemoScenario::OUT_OF_STOCK->value],
        ]);

        $provider = $this->registry->get('DEMO_A');
        $request = new PurchaseRequest(
            orderId: '01h1234567890abcdefghijklm',
            orderNumber: 'ORD-TEST-OOS',
            productId: $this->cardProduct->id,
            providerSku: 'SKU_PSN_10_A',
            amount: Money::of('480.000000', 'EGP'),
            productType: ProductType::VOUCHER
        );

        $result = $provider->purchase($request);

        $this->assertEquals(ProviderResultStatus::OUT_OF_STOCK, $result->status);
        $this->assertTrue($result->allowsFailover());
        $this->assertEquals('ERR_OUT_OF_STOCK', $result->errorCode);
    }

    public function test_purchase_timeout_unknown_scenario_disallows_immediate_failover(): void
    {
        $this->providerProductA->update([
            'provider_metadata' => ['scenario' => DemoScenario::TIMEOUT_UNKNOWN->value],
        ]);

        $provider = $this->registry->get('DEMO_A');
        $request = new PurchaseRequest(
            orderId: '01h1234567890abcdefghijklm',
            orderNumber: 'ORD-TEST-TIMEOUT',
            productId: $this->cardProduct->id,
            providerSku: 'SKU_PSN_10_A',
            amount: Money::of('480.000000', 'EGP'),
            productType: ProductType::VOUCHER
        );

        $result = $provider->purchase($request);

        $this->assertEquals(ProviderResultStatus::UNKNOWN, $result->status);
        $this->assertFalse($result->allowsFailover());
        $this->assertNotNull($result->providerReference);
    }

    public function test_order_status_reconciliation_returns_success(): void
    {
        $provider = $this->registry->get('DEMO_A');
        $status = $provider->getOrderStatus('DEMO-REF-SAMPLE123');

        $this->assertEquals(ProviderResultStatus::SUCCESS, $status->status);
        $this->assertEquals('DEMO-REF-SAMPLE123', $status->providerReference);
        $this->assertStringContainsString('DEMO', $status->voucherCode);
    }

    public function test_health_check_returns_provider_health_dto(): void
    {
        $provider = $this->registry->get('DEMO_A');
        $health = $provider->healthCheck();

        $this->assertTrue($health->healthy);
        $this->assertEquals(CircuitState::CLOSED, $health->circuitState);
    }
}
