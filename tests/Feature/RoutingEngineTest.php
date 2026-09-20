<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Product;
use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderHealthMetric;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Providers\Services\CircuitBreakerService;
use App\Domain\Providers\Services\RoutingEngine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class RoutingEngineTest extends TestCase
{
    use RefreshDatabase;

    protected RoutingEngine $routingEngine;

    protected CircuitBreakerService $circuitBreaker;

    protected Product $product;

    protected Provider $providerA;

    protected Provider $providerB;

    protected Provider $providerC;

    protected ProviderProduct $mappingA;

    protected ProviderProduct $mappingB;

    protected ProviderProduct $mappingC;

    protected function setUp(): void
    {
        parent::setUp();

        $this->routingEngine = app(RoutingEngine::class);
        $this->circuitBreaker = app(CircuitBreakerService::class);
        Cache::flush();

        $this->product = Product::factory()->create([
            'name_ar' => 'بطاقة بلايستيشن 100 درهم',
            'product_type' => ProductType::VOUCHER,
            'face_value' => '100.000000',
            'active' => true,
        ]);

        // Provider A: Cost 45.00
        $this->providerA = Provider::factory()->create([
            'name' => 'Supplier Alpha',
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
            'balance_snapshot' => '50000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);
        $this->mappingA = ProviderProduct::factory()->create([
            'provider_id' => $this->providerA->id,
            'product_id' => $this->product->id,
            'provider_sku' => 'SKU_PROD_A',
            'provider_cost' => '45.000000',
            'available' => true,
        ]);

        // Provider B: Cost 41.00 (Cheapest)
        $this->providerB = Provider::factory()->create([
            'name' => 'Supplier Beta',
            'code' => 'DEMO_B',
            'environment' => ProviderEnvironment::DEMO,
            'active' => true,
            'manual_priority' => 10,
        ]);
        ProviderHealthMetric::create([
            'provider_id' => $this->providerB->id,
            'success_rate_rolling' => '0.99500',
            'latency_ms_p50' => 110,
            'latency_ms_p95' => 220,
            'balance_snapshot' => '75000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);
        $this->mappingB = ProviderProduct::factory()->create([
            'provider_id' => $this->providerB->id,
            'product_id' => $this->product->id,
            'provider_sku' => 'SKU_PROD_B',
            'provider_cost' => '41.000000',
            'available' => true,
        ]);

        // Provider C: Cost 50.00 (Most Expensive)
        $this->providerC = Provider::factory()->create([
            'name' => 'Supplier Gamma',
            'code' => 'DEMO_C',
            'environment' => ProviderEnvironment::DEMO,
            'active' => true,
            'manual_priority' => 5,
        ]);
        ProviderHealthMetric::create([
            'provider_id' => $this->providerC->id,
            'success_rate_rolling' => '0.95000',
            'latency_ms_p50' => 200,
            'latency_ms_p95' => 450,
            'balance_snapshot' => '30000.000000',
            'circuit_state' => CircuitState::CLOSED,
            'calculated_at' => now(),
        ]);
        $this->mappingC = ProviderProduct::factory()->create([
            'provider_id' => $this->providerC->id,
            'product_id' => $this->product->id,
            'provider_sku' => 'SKU_PROD_C',
            'provider_cost' => '50.000000',
            'available' => true,
        ]);
    }

    public function test_routing_engine_selects_highest_scoring_candidate_deterministically(): void
    {
        $decision = $this->routingEngine->route($this->product);

        $this->assertTrue($decision->hasCandidate());
        $this->assertEquals('DEMO_B', $decision->selectedCandidate?->providerCode());
        $this->assertEquals('41.000000', $decision->selectedCandidate?->providerCost()->amount);
        $this->assertCount(3, $decision->eligibleCandidates);
        $this->assertCount(0, $decision->rejectedCandidates);

        // Verify failover candidates order: B first (selected), then A, then C
        $failovers = $decision->getFailoverCandidates();
        $this->assertCount(2, $failovers);
        $this->assertEquals('DEMO_A', $failovers[0]->providerCode());
        $this->assertEquals('DEMO_C', $failovers[1]->providerCode());
    }

    public function test_candidate_filter_rejects_inactive_provider_with_clear_reason(): void
    {
        $this->providerB->update(['active' => false]);

        $decision = $this->routingEngine->route($this->product);

        $this->assertTrue($decision->hasCandidate());
        $this->assertEquals('DEMO_A', $decision->selectedCandidate?->providerCode());
        $this->assertCount(2, $decision->eligibleCandidates);
        $this->assertCount(1, $decision->rejectedCandidates);

        $rejected = $decision->rejectedCandidates[0];
        $this->assertEquals('DEMO_B', $rejected['provider_code']);
        $this->assertStringContainsString('معطّل', $rejected['reason']);
    }

    public function test_candidate_filter_rejects_out_of_stock_product_mapping(): void
    {
        $this->mappingB->update(['available' => false]);

        $decision = $this->routingEngine->route($this->product);

        $this->assertEquals('DEMO_A', $decision->selectedCandidate?->providerCode());
        $this->assertCount(1, $decision->rejectedCandidates);
        $this->assertEquals('DEMO_B', $decision->rejectedCandidates[0]['provider_code']);
        $this->assertStringContainsString('غير متوفر في مخزون المورد', $decision->rejectedCandidates[0]['reason']);
    }

    public function test_circuit_breaker_tripping_excludes_provider_from_candidates(): void
    {
        // Trip circuit breaker on Provider B
        $this->circuitBreaker->trip($this->providerB);

        $decision = $this->routingEngine->route($this->product);

        $this->assertEquals('DEMO_A', $decision->selectedCandidate?->providerCode());
        $rejectedCodes = array_column($decision->rejectedCandidates, 'provider_code');
        $this->assertContains('DEMO_B', $rejectedCodes);

        $reason = $decision->rejectedCandidates[0]['reason'];
        $this->assertStringContainsString('قاطع الدائرة مفتوح', $reason);
    }

    public function test_circuit_breaker_consecutive_failures_trips_to_open(): void
    {
        $this->assertTrue($this->circuitBreaker->isAvailable($this->providerA));

        // Record 5 consecutive failures
        for ($i = 0; $i < 5; $i++) {
            $this->circuitBreaker->recordFailure($this->providerA);
        }

        $this->assertFalse($this->circuitBreaker->isAvailable($this->providerA));
        $this->assertEquals(CircuitState::OPEN, $this->circuitBreaker->getCircuitState($this->providerA));
    }

    public function test_circuit_breaker_success_resets_half_open_to_closed(): void
    {
        $this->circuitBreaker->setCircuitState($this->providerA, CircuitState::HALF_OPEN);
        $this->assertEquals(CircuitState::HALF_OPEN, $this->circuitBreaker->getCircuitState($this->providerA));

        $this->circuitBreaker->recordSuccess($this->providerA);
        $this->assertEquals(CircuitState::CLOSED, $this->circuitBreaker->getCircuitState($this->providerA));
    }

    public function test_circuit_breaker_failure_during_half_open_trips_immediately_to_open(): void
    {
        $this->circuitBreaker->setCircuitState($this->providerA, CircuitState::HALF_OPEN);

        $this->circuitBreaker->recordFailure($this->providerA);
        $this->assertEquals(CircuitState::OPEN, $this->circuitBreaker->getCircuitState($this->providerA));
    }

    public function test_candidate_filter_rejects_insufficient_provider_balance(): void
    {
        $metric = $this->providerB->latestHealthMetric;
        $metric->update(['balance_snapshot' => '10.000000']); // Product cost is 41.00

        $decision = $this->routingEngine->route($this->product);

        $this->assertEquals('DEMO_A', $decision->selectedCandidate?->providerCode());
        $rejected = collect($decision->rejectedCandidates)->firstWhere('provider_code', 'DEMO_B');
        $this->assertNotNull($rejected);
        $this->assertStringContainsString('رصيد حساب المورد غير كافٍ', $rejected['reason']);
    }

    public function test_routing_decision_audit_payload_contains_observability_fields(): void
    {
        $decision = $this->routingEngine->route($this->product);
        $payload = $decision->toAuditPayload();

        $this->assertArrayHasKey('selected_provider', $payload);
        $this->assertArrayHasKey('eligible_count', $payload);
        $this->assertArrayHasKey('candidates', $payload);
        $this->assertArrayHasKey('rejected_count', $payload);
        $this->assertArrayHasKey('weights', $payload);

        $this->assertEquals('DEMO_B', $payload['selected_provider']['code']);
        $this->assertEquals(3, $payload['eligible_count']);
        $this->assertArrayHasKey('cost_score', $payload['selected_provider']['score_breakdown']);
    }
}
