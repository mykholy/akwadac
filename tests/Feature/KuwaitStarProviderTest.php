<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Providers\DataTransferObjects\PurchaseRequest;
use App\Domain\Providers\Enums\ProviderResultStatus as Status;
use App\Domain\Providers\KuwaitStar\KuwaitStarProvider;
use App\Domain\Providers\Services\ProviderCostConverter;
use App\Domain\Providers\Services\ProviderRegistry;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KuwaitStarProviderTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'cache.default' => 'array',
            'kuwait-star.base_url' => 'https://sandbox.eezee-pay.com',
            'kuwait-star.mode' => 'sandbox',
            'kuwait-star.username' => 'test',
            'kuwait-star.password' => 'test-only',
            'kuwait-star.orders_enabled' => true,
            'kuwait-star.usd_to_egp' => '50',
        ]);
        Http::preventStrayRequests();
    }

    private function request(): PurchaseRequest
    {
        return new PurchaseRequest('order-test-1', 'ORD-1', 'product-1', '3', Money::of('2', 'USD'), ProductType::VOUCHER);
    }

    private function response(array $data): array
    {
        return ['success' => true, 'status' => 200, 'data' => $data];
    }

    private function fakePurchase(array $purchase): void
    {
        Http::fake([
            '*/login' => Http::response($this->response(['token' => ['access_token' => 'test-token']])),
            '*/products/check' => Http::response($this->response(['is_available' => true, 'stock' => true, 'wallet_balance' => 10, 'total_amount' => 2])),
            '*/order/create' => Http::response($purchase),
        ]);
    }

    public function test_success_uses_numeric_product_id_and_does_not_persist_pin_in_metadata(): void
    {
        $this->fakePurchase($this->response(['code' => 'supplier-123', 'status' => 'Done', 'qty' => 1, 'total' => 2, 'currency' => '$',
            'items' => [['product_id' => 3, 'pin' => 'TEST-PIN', 'serial' => 'TEST-SERIAL']]]));
        $provider = app(ProviderRegistry::class)->get('KUWAIT_STAR');
        $this->assertInstanceOf(KuwaitStarProvider::class, $provider);
        $result = $provider->purchase($this->request());
        $this->assertSame(Status::SUCCESS, $result->status);
        $this->assertSame('TEST-PIN', $result->voucherCode);
        $this->assertStringNotContainsString('TEST-PIN', json_encode($result->rawPayload));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/order/create')
            && $request['payment_ref'] === 'RK-order-test-1'
            && $request['cart'] === [['product_id' => 3, 'qty' => 1]]);
        Http::assertSentCount(3);
    }

    public function test_ambiguous_response_never_retries_or_allows_failover(): void
    {
        $this->fakePurchase(['success' => false, 'status' => 205]);
        $result = app(KuwaitStarProvider::class)->purchase($this->request());
        $this->assertSame(Status::UNKNOWN, $result->status);
        $this->assertFalse($result->allowsFailover());
        $this->assertSame('RK-order-test-1', $result->rawPayload['payment_ref']);
        Http::assertSentCount(3);
    }

    public function test_done_without_pin_is_not_success(): void
    {
        $this->fakePurchase($this->response(['code' => 'supplier-123', 'status' => 'Done', 'qty' => 1, 'total' => 2, 'currency' => '$', 'items' => []]));
        $result = app(KuwaitStarProvider::class)->purchase($this->request());
        $this->assertSame(Status::UNKNOWN, $result->status);
        $this->assertSame('supplier-123', $result->providerReference);
    }

    public function test_disabled_provider_never_sends_requests(): void
    {
        config(['kuwait-star.orders_enabled' => false]);
        Http::fake();
        $this->assertSame(Status::UNAVAILABLE, app(KuwaitStarProvider::class)->purchase($this->request())->status);
        Http::assertNothingSent();
    }

    public function test_production_environment_can_inspect_sandbox_but_cannot_purchase(): void
    {
        $this->app->instance('env', 'production');
        Http::fake([
            '*/login' => Http::response($this->response(['token' => ['access_token' => 'test-token']])),
            '*/me/balance' => Http::response($this->response(['wallet_currency_symbol' => '
    {
        $this->assertSame('100.000000', ProviderCostConverter::convert(Money::of('2', 'USD'))->amount);
        config(['kuwait-star.usd_to_egp' => null]);
        $this->expectException(\DomainException::class);
        ProviderCostConverter::convert(Money::of('2', 'USD'));
    }
}
, 'wallet_balance' => 10])),
            '*/products?*' => Http::response($this->response([['id' => 3, 'unit_price' => 2]])),
        ]);
        $provider = app(KuwaitStarProvider::class);
        $this->assertSame('10.000000', $provider->getBalance()->available->amount);
        $this->assertSame(3, app(\App\Domain\Providers\KuwaitStar\EezeePayClient::class)->products(6)[0]['id']);
        $this->assertSame(Status::UNAVAILABLE, $provider->purchase($this->request())->status);
        Http::assertSentCount(3);
    }

    public function test_read_method_cannot_submit_purchase(): void
    {
        Http::fake();
        try {
            app(\App\Domain\Providers\KuwaitStar\EezeePayClient::class)->read('POST', '/order/create');
            $this->fail('Read-only API must reject purchase endpoint.');
        } catch (\App\Domain\Providers\KuwaitStar\KuwaitStarInspectionException) {
            Http::assertNothingSent();
        }
    }

    public function test_usd_cost_conversion_is_explicit(): void
    {
        $this->assertSame('100.000000', ProviderCostConverter::convert(Money::of('2', 'USD'))->amount);
        config(['kuwait-star.usd_to_egp' => null]);
        $this->expectException(\DomainException::class);
        ProviderCostConverter::convert(Money::of('2', 'USD'));
    }
}
