<?php

declare(strict_types=1);

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Brand;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Pricing\Enums\MarkupType;
use App\Domain\Pricing\Models\PricingRule;
use App\Domain\Pricing\Services\PricingCalculationService;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('pricing calculation service calculates percentage and fixed markups accurately without floats', function () {
    $service = app(PricingCalculationService::class);

    $product = Product::factory()->create(['face_value' => '100.000000']);
    $provider = Provider::factory()->create(['active' => true]);

    // Provider cost = 80.000000
    ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product->id,
        'provider_cost' => '80.000000',
        'available' => true,
    ]);

    // Test 1: Percentage markup 10% -> merchant cost = 88.000000
    PricingRule::create([
        'product_id' => $product->id,
        'markup_type' => MarkupType::PERCENTAGE,
        'markup_value' => '10.000000',
        'suggested_retail_markup' => '15.000000',
        'priority' => 10,
        'active' => true,
    ]);

    $result = $service->calculate($product);

    expect($result->baseCost->amount)->toBe('80.000000')
        ->and($result->merchantCost->amount)->toBe('88.000000')
        ->and($result->suggestedRetailPrice->amount)->toBe('100.000000') // Face value is 100 >= 88
        ->and($result->expectedProfit->amount)->toBe('12.000000') // 100 - 88 = 12
        ->and($result->isAvailable)->toBeTrue();

    // Test 2: Fixed markup 7.500000 on merchant specific rule
    $merchant = Merchant::factory()->create();
    PricingRule::create([
        'product_id' => $product->id,
        'merchant_id' => $merchant->id,
        'markup_type' => MarkupType::FIXED,
        'markup_value' => '7.500000',
        'suggested_retail_markup' => null,
        'priority' => 20, // higher priority
        'active' => true,
    ]);

    $merchantResult = $service->calculate($product, $merchant);
    expect($merchantResult->merchantCost->amount)->toBe('87.500000');
});

test('pricing calculation service marks product unavailable if all provider mappings are out of stock', function () {
    $service = app(PricingCalculationService::class);
    $product = Product::factory()->create(['face_value' => '50.000000']);
    $provider = Provider::factory()->create(['active' => true]);

    ProviderProduct::factory()->unavailable()->create([
        'provider_id' => $provider->id,
        'product_id' => $product->id,
        'provider_cost' => '40.000000',
    ]);

    $result = $service->calculate($product);
    expect($result->isAvailable)->toBeFalse();
});

test('catalog index displays products with real-time merchant pricing and filters by category and type', function () {
    $categoryA = Category::factory()->create(['slug' => 'gaming-cards', 'name_ar' => 'ألعاب']);
    $categoryB = Category::factory()->create(['slug' => 'recharge-cards', 'name_ar' => 'شحن']);

    $brand = Brand::factory()->create(['name' => 'PUBG Mobile']);

    $product1 = Product::factory()->voucher()->create([
        'category_id' => $categoryA->id,
        'brand_id' => $brand->id,
        'name_ar' => 'ببجي 60 شدة',
        'face_value' => '45.000000',
        'active' => true,
    ]);

    $product2 = Product::factory()->directTopup()->create([
        'category_id' => $categoryB->id,
        'name_ar' => 'فودافون كاش 25',
        'face_value' => '25.000000',
        'active' => true,
    ]);

    $provider = Provider::factory()->create(['active' => true]);
    ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product1->id,
        'provider_cost' => '40.000000',
        'available' => true,
    ]);
    ProviderProduct::factory()->create([
        'provider_id' => $provider->id,
        'product_id' => $product2->id,
        'provider_cost' => '24.000000',
        'available' => true,
    ]);

    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);
    Wallet::factory()->create(['merchant_id' => $merchant->id, 'available_balance' => '1000.000000']);

    // 1. Unfiltered request
    $response = $this->actingAs($user, 'merchant')->get('/products');
    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Catalog/Index')
        ->has('products', 2)
    );

    // 2. Filter by category
    $filteredCategoryResponse = $this->actingAs($user, 'merchant')->get('/products?category=gaming-cards');
    $filteredCategoryResponse->assertStatus(200);
    $filteredCategoryResponse->assertInertia(fn (Assert $page) => $page
        ->component('Catalog/Index')
        ->has('products', 1)
        ->where('products.0.name_ar', 'ببجي 60 شدة')
    );

    // 3. Filter by product type
    $filteredTypeResponse = $this->actingAs($user, 'merchant')->get('/products?type='.ProductType::DIRECT_TOPUP->value);
    $filteredTypeResponse->assertStatus(200);
    $filteredTypeResponse->assertInertia(fn (Assert $page) => $page
        ->component('Catalog/Index')
        ->has('products', 1)
        ->where('products.0.name_ar', 'فودافون كاش 25')
    );

    // 4. Search query
    $searchResponse = $this->actingAs($user, 'merchant')->get('/products?search=فودافون');
    $searchResponse->assertStatus(200);
    $searchResponse->assertInertia(fn (Assert $page) => $page
        ->component('Catalog/Index')
        ->has('products', 1)
        ->where('products.0.name_ar', 'فودافون كاش 25')
    );
});

test('product detail view never leaks provider cost or supplier identities to merchant', function () {
    $category = Category::factory()->create();
    $product = Product::factory()->voucher()->create([
        'category_id' => $category->id,
        'name_ar' => 'بطاقة اختبار آمنة',
        'face_value' => '100.000000',
        'slug' => 'safe-test-card',
    ]);

    $secretProvider = Provider::factory()->create([
        'code' => 'SUPER_SECRET_SUPPLIER_XYZ',
        'name' => 'Top Secret Supplier LLC',
        'active' => true,
    ]);

    ProviderProduct::factory()->create([
        'provider_id' => $secretProvider->id,
        'product_id' => $product->id,
        'provider_cost' => '82.500000',
        'available' => true,
    ]);

    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);

    $response = $this->actingAs($user, 'merchant')->get('/products/safe-test-card');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Catalog/Show')
        ->where('product.name_ar', 'بطاقة اختبار آمنة')
        ->has('product.merchant_cost')
        ->has('product.suggested_retail_price')
        ->has('product.expected_profit')
        ->missing('product.provider')
        ->missing('product.provider_products')
        ->missing('product.base_cost')
    );

    // Also assert raw response body does not leak secret provider strings
    $content = $response->getContent();
    expect($content)->not->toContain('SUPER_SECRET_SUPPLIER_XYZ')
        ->and($content)->not->toContain('Top Secret Supplier LLC')
        ->and($content)->not->toContain('82.500000');
});

test('production merchants cannot buy from unregistered or demo-backed production suppliers', function () {
    $merchant = Merchant::factory()->production()->create();
    Wallet::factory()->create(['merchant_id' => $merchant->id]);
    $product = Product::factory()->voucher()->create();
    foreach (['PROV_FAKE_LIVE', 'UNREGISTERED_LIVE'] as $code) {
        $provider = Provider::factory()->create([
            'code' => $code,
            'active' => true,
            'environment' => \App\Domain\Providers\Enums\ProviderEnvironment::PRODUCTION,
        ]);
        ProviderProduct::factory()->create([
            'provider_id' => $provider->id,
            'product_id' => $product->id,
            'available' => true,
            'cost_currency' => 'EGP',
        ]);
    }

    expect(app(PricingCalculationService::class)->calculate($product, $merchant)->isAvailable)->toBeFalse();
});
