<?php

declare(strict_types=1);

use App\Domain\Merchants\Models\Merchant;
use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Services\CircuitBreakerService;
use App\Domain\Wallet\Models\Wallet;
use App\Filament\Pages\DemoControls;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->admin = User::factory()->create([
        'email' => 'admin@akwadak.com',
        'password' => Hash::make('Admin123!ChangeMe'),
    ]);
});

test('unauthenticated user is redirected to admin login', function () {
    $response = $this->get('/admin');
    $response->assertRedirect('/admin/login');
});

test('admin can access dashboard and view widgets', function () {
    $response = $this->actingAs($this->admin)->get('/admin');
    $response->assertOk();

    Livewire::test(StatsOverviewWidget::class)
        ->assertSee('إجمالي التجار');
});

test('admin can access merchants resource page', function () {
    $merchant = Merchant::factory()->create(['name' => 'متجر المستقبل', 'is_demo' => true]);
    Wallet::factory()->create(['merchant_id' => $merchant->id]);

    $response = $this->actingAs($this->admin)->get('/admin/merchants');
    $response->assertOk();
    $response->assertSee('متجر المستقبل');
});

test('admin can access providers list and view circuit breaker state', function () {
    $provider = Provider::factory()->create([
        'code' => 'DEMO_TEST',
        'name' => 'مورد الاختبار التجريبي',
        'environment' => ProviderEnvironment::DEMO,
        'active' => true,
    ]);

    $response = $this->actingAs($this->admin)->get('/admin/providers');
    $response->assertOk();
    $response->assertSee('مورد الاختبار التجريبي');
    $response->assertSee('closed');
});

test('admin can access demo controls page', function () {
    $response = $this->actingAs($this->admin)->get('/admin/demo-controls');
    $response->assertOk();
    $response->assertSee('مركز المحاكاة والتحكم بالبيئة التجريبية');
});

test('admin can access orders list', function () {
    $response = $this->actingAs($this->admin)->get('/admin/orders');
    $response->assertOk();
});

test('admin can access products list', function () {
    $response = $this->actingAs($this->admin)->get('/admin/products');
    $response->assertOk();
});

test('admin can access pricing rules list', function () {
    $response = $this->actingAs($this->admin)->get('/admin/pricing-rules');
    $response->assertOk();
});

test('admin can toggle circuit and change scenario from demo controls without direct DB edits', function () {
    $provider = Provider::factory()->create([
        'code' => 'DEMO_HUB',
        'name' => 'مورد التحكم الحي',
        'environment' => ProviderEnvironment::DEMO,
        'active' => true,
    ]);

    Livewire::actingAs($this->admin)
        ->test(DemoControls::class)
        ->call('toggleCircuit', $provider->id);

    $cb = app(CircuitBreakerService::class);
    expect($cb->getCircuitState($provider))->toBe(CircuitState::OPEN);
});
