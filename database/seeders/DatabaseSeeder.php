<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@akwadak.com'],
            [
                'name' => 'مدير منصة أكوادك',
                'password' => Hash::make('Admin123!ChangeMe'),
            ]
        );

        $this->call([
            DemoMerchantSeeder::class,
            CatalogAndPricingSeeder::class,
        ]);
    }
}
