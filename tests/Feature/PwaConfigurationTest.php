<?php

declare(strict_types=1);

use App\Domain\Merchants\Enums\MerchantUserRole;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('pwa manifest exists, is valid json and has required properties', function () {
    $manifestPath = public_path('manifest.json');
    expect(file_exists($manifestPath))->toBeTrue();

    $content = file_get_contents($manifestPath);
    $data = json_decode($content, true);

    expect($data)->toBeArray()
        ->and($data['name'])->toBe('أكوادك — منصة التاجر')
        ->and($data['short_name'])->toBe('أكوادك')
        ->and($data['start_url'])->toBe('/')
        ->and($data['display'])->toBe('standalone')
        ->and($data['dir'])->toBe('rtl')
        ->and($data['icons'])->toBeArray()
        ->and(count($data['icons']))->toBeGreaterThanOrEqual(2);

    // Verify icon files physically exist
    foreach ($data['icons'] as $icon) {
        $iconFile = public_path(ltrim($icon['src'], '/'));
        expect(file_exists($iconFile))->toBeTrue();
    }
});

test('service worker file is generated in build directory', function () {
    $swPath = public_path('build/sw.js');
    expect(file_exists($swPath))->toBeTrue();

    $swContent = file_get_contents($swPath);
    expect(strlen($swContent))->toBeGreaterThan(0);
});

test('offline fallback route renders successfully without auth', function () {
    $response = $this->get(route('offline'));
    $response->assertOk();
});

test('authenticated shell contains pwa meta tags and manifest link', function () {
    $merchant = Merchant::factory()->create(['is_demo' => true]);
    $user = MerchantUser::factory()->create([
        'merchant_id' => $merchant->id,
        'role' => MerchantUserRole::OWNER,
    ]);
    Wallet::factory()->create(['merchant_id' => $merchant->id]);

    $response = $this->actingAs($user, 'merchant')->get(route('merchant.home'));
    $response->assertOk();

    $content = $response->getContent();
    expect(str_contains($content, 'rel="manifest"'))->toBeTrue()
        ->and(str_contains($content, 'name="theme-color"'))->toBeTrue()
        ->and(str_contains($content, 'name="mobile-web-app-capable"'))->toBeTrue()
        ->and(str_contains($content, 'dir="rtl"'))->toBeTrue();
});
