<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Brand;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Pricing\Enums\MarkupType;
use App\Domain\Pricing\Models\PricingRule;
use App\Domain\Providers\Enums\CircuitState;
use App\Domain\Providers\Enums\ProviderEnvironment;
use App\Domain\Providers\Models\Provider;
use App\Domain\Providers\Models\ProviderHealthMetric;
use App\Domain\Providers\Models\ProviderProduct;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogAndPricingSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Providers
        $providerA = Provider::firstOrCreate(
            ['code' => 'DEMO_A'],
            [
                'name' => 'المورد التجريبي ألف (Alpha Direct)',
                'environment' => ProviderEnvironment::DEMO,
                'active' => true,
                'manual_priority' => 20,
                'config' => ['speed' => 'fast', 'success_rate' => 0.99],
            ]
        );

        $providerB = Provider::firstOrCreate(
            ['code' => 'DEMO_B'],
            [
                'name' => 'المورد التجريبي باء (Beta Global)',
                'environment' => ProviderEnvironment::DEMO,
                'active' => true,
                'manual_priority' => 10,
                'config' => ['speed' => 'normal', 'success_rate' => 0.98],
            ]
        );

        $providerC = Provider::firstOrCreate(
            ['code' => 'DEMO_C'],
            [
                'name' => 'المورد التجريبي جيم (Gamma Express)',
                'environment' => ProviderEnvironment::DEMO,
                'active' => true,
                'manual_priority' => 5,
                'config' => ['speed' => 'ultra_fast', 'success_rate' => 0.97],
            ]
        );

        // Provider Health Metrics
        foreach ([$providerA, $providerB, $providerC] as $prov) {
            ProviderHealthMetric::create([
                'provider_id' => $prov->id,
                'success_rate_rolling' => '0.98500',
                'latency_ms_p50' => 120,
                'latency_ms_p95' => 300,
                'balance_snapshot' => '100000.000000',
                'circuit_state' => CircuitState::CLOSED,
                'calculated_at' => now(),
            ]);
        }

        // 2. Categories
        $catGaming = Category::firstOrCreate(['slug' => 'gaming'], [
            'name_ar' => 'ألعاب وتطبيقات',
            'name_en' => 'Gaming & Apps',
            'icon' => 'gamepad-2',
            'sort_order' => 1,
            'active' => true,
        ]);

        $catGiftCards = Category::firstOrCreate(['slug' => 'gift-cards'], [
            'name_ar' => 'بطاقات الهدايا',
            'name_en' => 'Gift Cards',
            'icon' => 'gift',
            'sort_order' => 2,
            'active' => true,
        ]);

        $catRecharge = Category::firstOrCreate(['slug' => 'mobile-recharge'], [
            'name_ar' => 'شحن الرصيد والإنترنت',
            'name_en' => 'Mobile Recharge',
            'icon' => 'smartphone',
            'sort_order' => 3,
            'active' => true,
        ]);

        $catEntertainment = Category::firstOrCreate(['slug' => 'entertainment'], [
            'name_ar' => 'بث وترفيه',
            'name_en' => 'Entertainment',
            'icon' => 'tv',
            'sort_order' => 4,
            'active' => true,
        ]);

        $catShopping = Category::firstOrCreate(['slug' => 'shopping'], [
            'name_ar' => 'قسائم تسوق',
            'name_en' => 'Shopping',
            'icon' => 'shopping-bag',
            'sort_order' => 5,
            'active' => true,
        ]);

        // 3. Brands
        $brands = [
            'pubg' => Brand::firstOrCreate(['slug' => 'pubg-mobile'], ['name' => 'PUBG Mobile', 'active' => true]),
            'freefire' => Brand::firstOrCreate(['slug' => 'free-fire'], ['name' => 'Free Fire', 'active' => true]),
            'playstation' => Brand::firstOrCreate(['slug' => 'playstation'], ['name' => 'PlayStation', 'active' => true]),
            'xbox' => Brand::firstOrCreate(['slug' => 'xbox'], ['name' => 'Xbox', 'active' => true]),
            'steam' => Brand::firstOrCreate(['slug' => 'steam'], ['name' => 'Steam', 'active' => true]),
            'razer' => Brand::firstOrCreate(['slug' => 'razer-gold'], ['name' => 'Razer Gold', 'active' => true]),
            'googleplay' => Brand::firstOrCreate(['slug' => 'google-play'], ['name' => 'Google Play', 'active' => true]),
            'apple' => Brand::firstOrCreate(['slug' => 'apple'], ['name' => 'Apple', 'active' => true]),
            'netflix' => Brand::firstOrCreate(['slug' => 'netflix'], ['name' => 'Netflix', 'active' => true]),
            'amazon' => Brand::firstOrCreate(['slug' => 'amazon'], ['name' => 'Amazon', 'active' => true]),
            'vodafone' => Brand::firstOrCreate(['slug' => 'vodafone'], ['name' => 'Vodafone Egypt', 'active' => true]),
            'orange' => Brand::firstOrCreate(['slug' => 'orange'], ['name' => 'Orange Egypt', 'active' => true]),
        ];

        // 4. Canonical Products (17 total with all special demo scenarios covered)
        $catalog = [
            [
                'slug' => 'pubg-60-uc-voucher',
                'name_ar' => 'ببجي 60 شدة (كود رقمي)',
                'category' => $catGaming,
                'brand' => $brands['pubg'],
                'type' => ProductType::VOUCHER,
                'face_value' => '45.000000',
                'costs' => ['A' => '39.500000', 'B' => '40.000000', 'C' => '41.000000'],
                'meta' => ['uc' => 60],
            ],
            [
                'slug' => 'pubg-325-uc-voucher',
                'name_ar' => 'ببجي 325 شدة (كود رقمي)',
                'category' => $catGaming,
                'brand' => $brands['pubg'],
                'type' => ProductType::VOUCHER,
                'face_value' => '230.000000',
                'costs' => ['A' => '210.000000', 'B' => '208.500000', 'C' => '212.000000'],
                'meta' => ['uc' => 325],
            ],
            [
                'slug' => 'pubg-60-uc-direct',
                'name_ar' => 'ببجي 60 شدة (شحن مباشر بالمعرف)',
                'category' => $catGaming,
                'brand' => $brands['pubg'],
                'type' => ProductType::DIRECT_TOPUP,
                'face_value' => '45.000000',
                'costs' => ['A' => '40.000000', 'B' => '39.800000'],
                'meta' => ['requires_player_id' => true, 'player_id_label' => 'معرف اللاعب (Player ID)'],
            ],
            [
                'slug' => 'freefire-100-diamonds-voucher',
                'name_ar' => 'فري فاير 100 + 10 جوهرة (كود)',
                'category' => $catGaming,
                'brand' => $brands['freefire'],
                'type' => ProductType::VOUCHER,
                'face_value' => '50.000000',
                'costs' => ['A' => '44.000000', 'B' => '43.500000', 'C' => '45.000000'],
                'meta' => ['diamonds' => 110],
            ],
            [
                'slug' => 'freefire-530-diamonds-direct',
                'name_ar' => 'فري فاير 530 جوهرة (شحن فوري بالمعرف)',
                'category' => $catGaming,
                'brand' => $brands['freefire'],
                'type' => ProductType::DIRECT_TOPUP,
                'face_value' => '250.000000',
                'costs' => ['A' => '225.000000', 'B' => '228.000000'],
                'meta' => ['requires_player_id' => true, 'player_id_label' => 'معرف حساب فري فاير (UID)'],
            ],
            [
                'slug' => 'playstation-10-usd-us',
                'name_ar' => 'بلايستيشن 10 دولار (المتجر الأمريكي)',
                'category' => $catGiftCards,
                'brand' => $brands['playstation'],
                'type' => ProductType::VOUCHER,
                'face_value' => '500.000000',
                'costs' => ['A' => '460.000000', 'B' => '455.000000', 'C' => '462.000000'],
                'meta' => ['region' => 'US', 'value_usd' => 10],
            ],
            [
                'slug' => 'playstation-20-usd-us',
                'name_ar' => 'بلايستيشن 20 دولار (المتجر الأمريكي)',
                'category' => $catGiftCards,
                'brand' => $brands['playstation'],
                'type' => ProductType::VOUCHER,
                'face_value' => '1000.000000',
                'costs' => ['A' => '915.000000', 'B' => '910.000000', 'C' => '920.000000'],
                'meta' => ['region' => 'US', 'value_usd' => 20],
            ],
            [
                'slug' => 'xbox-10-usd-us',
                'name_ar' => 'إكس بوكس 10 دولار (أمريكي)',
                'category' => $catGiftCards,
                'brand' => $brands['xbox'],
                'type' => ProductType::VOUCHER,
                'face_value' => '500.000000',
                'costs' => ['A' => '458.000000', 'B' => '460.000000'],
                'meta' => ['region' => 'US', 'value_usd' => 10],
            ],
            [
                'slug' => 'steam-10-usd-global',
                'name_ar' => 'ستيم 10 دولار (عالمي)',
                'category' => $catGiftCards,
                'brand' => $brands['steam'],
                'type' => ProductType::VOUCHER,
                'face_value' => '500.000000',
                'costs' => ['A' => '465.000000', 'B' => '462.000000', 'C' => '468.000000'],
                'meta' => ['region' => 'GLOBAL', 'value_usd' => 10],
            ],
            [
                'slug' => 'razer-gold-10-usd-global',
                'name_ar' => 'ريزر جولد 10 دولار (شحن عالمي)',
                'category' => $catGaming,
                'brand' => $brands['razer'],
                'type' => ProductType::VOUCHER,
                'face_value' => '500.000000',
                'costs' => ['A' => '455.000000', 'B' => '450.000000'],
                'meta' => ['value_usd' => 10],
            ],
            [
                'slug' => 'google-play-5-usd-us',
                'name_ar' => 'جوجل بلاي 5 دولار (أمريكي)',
                'category' => $catGiftCards,
                'brand' => $brands['googleplay'],
                'type' => ProductType::VOUCHER,
                'face_value' => '250.000000',
                'costs' => ['A' => '230.000000', 'B' => '228.000000'],
                'meta' => ['value_usd' => 5],
            ],
            [
                'slug' => 'apple-gift-card-5-usd-us',
                'name_ar' => 'أبل آيتونز 5 دولار (أمريكي)',
                'category' => $catGiftCards,
                'brand' => $brands['apple'],
                'type' => ProductType::VOUCHER,
                'face_value' => '250.000000',
                'costs' => ['A' => '232.000000', 'B' => '230.000000'],
                'meta' => ['value_usd' => 5],
            ],
            [
                'slug' => 'netflix-standard-1-month',
                'name_ar' => 'نتفليكس اشتراك شهر (قسيمة)',
                'category' => $catEntertainment,
                'brand' => $brands['netflix'],
                'type' => ProductType::VOUCHER,
                'face_value' => '200.000000',
                'costs' => ['A' => '180.000000', 'B' => '182.000000'],
                'meta' => ['plan' => 'Standard'],
            ],
            [
                'slug' => 'amazon-shopping-100-egp',
                'name_ar' => 'أمازون مصر 100 جنيه (قسيمة تسوق)',
                'category' => $catShopping,
                'brand' => $brands['amazon'],
                'type' => ProductType::VOUCHER,
                'face_value' => '100.000000',
                'costs' => ['A' => '94.000000', 'B' => '95.000000'],
                'meta' => ['value_egp' => 100],
            ],
            [
                'slug' => 'vodafone-recharge-25-egp',
                'name_ar' => 'فودافون كاش - شحن فوري 25 ج.م',
                'category' => $catRecharge,
                'brand' => $brands['vodafone'],
                'type' => ProductType::DIRECT_TOPUP,
                'face_value' => '25.000000',
                'costs' => ['A' => '24.200000', 'B' => '24.000000'],
                'meta' => ['requires_player_id' => true, 'player_id_label' => 'رقم هاتف فودافون (010XXXXXXXX)'],
            ],
            [
                'slug' => 'orange-recharge-50-egp',
                'name_ar' => 'أورنج مصر - شحن فوري 50 ج.م',
                'category' => $catRecharge,
                'brand' => $brands['orange'],
                'type' => ProductType::DIRECT_TOPUP,
                'face_value' => '50.000000',
                'costs' => ['A' => '48.500000', 'B' => '48.200000'],
                'meta' => ['requires_player_id' => true, 'player_id_label' => 'رقم هاتف أورنج (012XXXXXXXX)'],
            ],
            // 17. Scenario Demo Product: Provider A out-of-stock, Provider B available
            [
                'slug' => 'scenario-fallback-demo',
                'name_ar' => 'بطاقة تجربة التحويل التلقائي (Fallback Demo)',
                'category' => $catGaming,
                'brand' => $brands['pubg'],
                'type' => ProductType::VOUCHER,
                'face_value' => '100.000000',
                'costs' => ['A' => '85.000000', 'B' => '89.000000'],
                'special' => 'A_OUT_OF_STOCK',
                'meta' => ['scenario' => 'fallback'],
            ],
        ];

        foreach ($catalog as $item) {
            $product = Product::firstOrCreate(
                ['slug' => $item['slug']],
                [
                    'category_id' => $item['category']->id,
                    'brand_id' => $item['brand']?->id,
                    'name_ar' => $item['name_ar'],
                    'name_en' => Str::title(str_replace('-', ' ', $item['slug'])),
                    'product_type' => $item['type'],
                    'country_code' => 'EG',
                    'face_value' => $item['face_value'],
                    'face_currency' => 'EGP',
                    'image' => '/images/products/'.$item['slug'].'.png',
                    'active' => true,
                    'metadata' => $item['meta'] ?? [],
                ]
            );

            // Mappings for Provider A
            if (isset($item['costs']['A'])) {
                $isAvailable = ($item['special'] ?? null) !== 'A_OUT_OF_STOCK';
                ProviderProduct::firstOrCreate(
                    [
                        'provider_id' => $providerA->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'provider_sku' => 'SKU_A_'.$product->slug,
                        'provider_cost' => $item['costs']['A'],
                        'cost_currency' => 'EGP',
                        'available' => $isAvailable,
                        'provider_metadata' => ['stock' => $isAvailable ? 200 : 0],
                        'last_synced_at' => now(),
                    ]
                );
            }

            // Mappings for Provider B
            if (isset($item['costs']['B'])) {
                ProviderProduct::firstOrCreate(
                    [
                        'provider_id' => $providerB->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'provider_sku' => 'SKU_B_'.$product->slug,
                        'provider_cost' => $item['costs']['B'],
                        'cost_currency' => 'EGP',
                        'available' => true,
                        'provider_metadata' => ['stock' => 500],
                        'last_synced_at' => now(),
                    ]
                );
            }

            // Mappings for Provider C
            if (isset($item['costs']['C'])) {
                ProviderProduct::firstOrCreate(
                    [
                        'provider_id' => $providerC->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'provider_sku' => 'SKU_C_'.$product->slug,
                        'provider_cost' => $item['costs']['C'],
                        'cost_currency' => 'EGP',
                        'available' => true,
                        'provider_metadata' => ['stock' => 150],
                        'last_synced_at' => now(),
                    ]
                );
            }
        }

        // 5. Global Default Pricing Rule: 4% markup on provider cost, 8% suggested retail markup
        PricingRule::firstOrCreate(
            [
                'product_id' => null,
                'merchant_id' => null,
            ],
            [
                'markup_type' => MarkupType::PERCENTAGE,
                'markup_value' => '4.000000',
                'suggested_retail_markup' => '8.000000',
                'priority' => 0,
                'active' => true,
            ]
        );
    }
}
