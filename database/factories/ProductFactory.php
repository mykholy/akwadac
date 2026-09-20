<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Brand;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $nameAr = 'بطاقة '.fake()->unique()->words(2, true).' '.fake()->numberBetween(10, 500);

        return [
            'category_id' => Category::factory(),
            'brand_id' => Brand::factory(),
            'name_ar' => $nameAr,
            'name_en' => fake()->unique()->words(3, true),
            'slug' => Str::slug(fake()->unique()->slug()),
            'product_type' => ProductType::VOUCHER,
            'country_code' => 'EG',
            'face_value' => '100.000000',
            'face_currency' => 'EGP',
            'image' => '/images/products/card.png',
            'active' => true,
            'metadata' => ['denomination' => 100],
        ];
    }

    public function voucher(): static
    {
        return $this->state(fn (array $attributes) => [
            'product_type' => ProductType::VOUCHER,
        ]);
    }

    public function directTopup(): static
    {
        return $this->state(fn (array $attributes) => [
            'product_type' => ProductType::DIRECT_TOPUP,
            'metadata' => [
                'requires_player_id' => true,
                'player_id_label' => 'معرف اللاعب (Player ID)',
            ],
        ]);
    }
}
