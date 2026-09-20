<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Merchants\Enums\MerchantUserRole;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\Models\Wallet;
use App\Domain\Wallet\Models\WalletTransaction;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoMerchantSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::firstOrCreate(
            ['phone' => '01000000000'],
            [
                'name' => 'متجر النور',
                'status' => MerchantStatus::ACTIVE,
                'is_demo' => true,
            ]
        );

        // Owner user
        MerchantUser::firstOrCreate(
            ['phone' => '01000000000'],
            [
                'merchant_id' => $merchant->id,
                'name' => 'أحمد النور (المالك)',
                'password' => Hash::make('Demo123!ChangeMe'),
                'pin_hash' => Hash::make('1234'),
                'role' => MerchantUserRole::OWNER,
                'last_login_at' => now(),
            ]
        );

        // Staff user for role capability testing
        MerchantUser::firstOrCreate(
            ['phone' => '01011111111'],
            [
                'merchant_id' => $merchant->id,
                'name' => 'محمود كاشير (موظف)',
                'password' => Hash::make('Demo123!ChangeMe'),
                'pin_hash' => null,
                'role' => MerchantUserRole::STAFF,
                'last_login_at' => now(),
            ]
        );

        // Wallet with 50,000 EGP initial balance
        $wallet = Wallet::firstOrCreate(
            ['merchant_id' => $merchant->id],
            [
                'currency' => 'EGP',
                'available_balance' => '50000.000000',
                'reserved_balance' => '0.000000',
            ]
        );

        // Initial transaction ledger
        if ($wallet->transactions()->count() === 0) {
            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransactionType::DEMO_BONUS,
                'amount' => '50000.000000',
                'currency' => 'EGP',
                'reference_type' => 'system',
                'reference_id' => 'demo_init_'.Str::random(8),
                'balance_available_after' => '50000.000000',
                'balance_reserved_after' => '0.000000',
                'metadata' => [
                    'note' => 'رصيد المحفظة التجريبي المبدئي (50 ألف جنيه)',
                ],
                'created_at' => now(),
            ]);
        }
    }
}
