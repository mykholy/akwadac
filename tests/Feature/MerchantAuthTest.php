<?php

declare(strict_types=1);

use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Enums\MerchantUserRole;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Wallet\Models\Wallet;
use App\Policies\MerchantPolicy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('login screen can be rendered with demo credentials helper in non-production', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Auth/Login')
        ->has('demoCredentials')
    );
});

test('merchant owner can authenticate successfully with valid credentials', function () {
    $merchant = Merchant::factory()->create([
        'name' => 'متجر النور التجريبي',
        'status' => MerchantStatus::ACTIVE,
    ]);

    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '50000.000000',
    ]);

    $user = MerchantUser::factory()->create([
        'merchant_id' => $merchant->id,
        'phone' => '01000000000',
        'password' => Hash::make('Demo123!ChangeMe'),
        'role' => MerchantUserRole::OWNER,
    ]);

    $response = $this->post('/login', [
        'phone' => '01000000000',
        'password' => 'Demo123!ChangeMe',
        'remember' => true,
    ]);

    $this->assertAuthenticatedAs($user, 'merchant');
    $response->assertRedirect(route('merchant.home'));
});

test('merchant authentication fails with invalid password', function () {
    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    MerchantUser::factory()->create([
        'merchant_id' => $merchant->id,
        'phone' => '01000000000',
        'password' => Hash::make('CorrectPassword123'),
    ]);

    $response = $this->from('/login')->post('/login', [
        'phone' => '01000000000',
        'password' => 'WrongPassword',
    ]);

    $this->assertGuest('merchant');
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('phone');
});

test('login requests are rate limited after 5 consecutive failures', function () {
    RateLimiter::clear('01000000000|127.0.0.1');

    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    MerchantUser::factory()->create([
        'merchant_id' => $merchant->id,
        'phone' => '01000000000',
        'password' => Hash::make('Secret123'),
    ]);

    // Send 5 bad attempts
    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'phone' => '01000000000',
            'password' => 'BadPassword',
        ]);
    }

    // 6th attempt should be blocked by rate limiter
    $response = $this->post('/login', [
        'phone' => '01000000000',
        'password' => 'Secret123',
    ]);

    $this->assertGuest('merchant');
    $response->assertSessionHasErrors('phone');
    RateLimiter::clear('01000000000|127.0.0.1');
});

test('suspended or disabled merchant is strictly blocked from login', function () {
    $merchant = Merchant::factory()->suspended()->create();
    $user = MerchantUser::factory()->create([
        'merchant_id' => $merchant->id,
        'phone' => '01099999999',
        'password' => Hash::make('Demo123!ChangeMe'),
    ]);

    $response = $this->post('/login', [
        'phone' => '01099999999',
        'password' => 'Demo123!ChangeMe',
    ]);

    $this->assertGuest('merchant');
    $response->assertSessionHasErrors('phone');
});

test('authenticated merchant user of suspended merchant gets logged out by middleware', function () {
    $merchant = Merchant::factory()->suspended()->create();
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);

    $response = $this->actingAs($user, 'merchant')->get('/');

    $this->assertGuest('merchant');
    $response->assertRedirect('/login');
    $response->assertSessionHasErrors('phone');
});

test('merchant user can log out successfully and invalidate session', function () {
    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $user = MerchantUser::factory()->create(['merchant_id' => $merchant->id]);

    $response = $this->actingAs($user, 'merchant')->post('/logout');

    $this->assertGuest('merchant');
    $response->assertRedirect(route('merchant.login'));
});

test('inertia receives shared merchant auth and wallet props', function () {
    $merchant = Merchant::factory()->create([
        'name' => 'متجر التجربة',
        'status' => MerchantStatus::ACTIVE,
        'is_demo' => true,
    ]);

    $wallet = Wallet::factory()->create([
        'merchant_id' => $merchant->id,
        'available_balance' => '75000.000000',
        'reserved_balance' => '500.000000',
    ]);

    $user = MerchantUser::factory()->create([
        'merchant_id' => $merchant->id,
        'role' => MerchantUserRole::OWNER,
    ]);

    $response = $this->actingAs($user, 'merchant')->get('/');

    $response->assertStatus(200);
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Home')
        ->where('auth.user.id', $user->id)
        ->where('auth.user.is_owner', true)
        ->where('auth.user.is_staff', false)
        ->where('auth.merchant.name', 'متجر التجربة')
        ->where('auth.merchant.is_demo', true)
        ->where('auth.wallet.available_balance', '75000.000000')
        ->where('auth.wallet.reserved_balance', '500.000000')
    );
});

test('merchant user roles differentiate owner vs staff capabilities', function () {
    $merchant = Merchant::factory()->create(['status' => MerchantStatus::ACTIVE]);
    $owner = MerchantUser::factory()->create([
        'merchant_id' => $merchant->id,
        'role' => MerchantUserRole::OWNER,
    ]);
    $staff = MerchantUser::factory()->staff()->create([
        'merchant_id' => $merchant->id,
        'role' => MerchantUserRole::STAFF,
    ]);

    $policy = new MerchantPolicy;
    expect($policy->update($owner, $merchant))->toBeTrue()
        ->and($policy->update($staff, $merchant))->toBeFalse()
        ->and($policy->manageUsers($owner, $merchant))->toBeTrue()
        ->and($policy->manageUsers($staff, $merchant))->toBeFalse();
});
