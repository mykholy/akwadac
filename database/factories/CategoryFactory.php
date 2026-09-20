<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $nameAr = fake()->unique()->randomElement([
            'ألعاب وتطبيقات',
            'بطاقات هدايا',
            'اتصالات وإنترنت',
            'منصات ترفيه',
            'محافظ وبنوك',
        ]);

        return [
            'name_ar' => $nameAr,
            'name_en' => fake()->unique()->words(2, true),
            'slug' => Str::slug(fake()->unique()->slug()),
            'icon' => 'gamepad-2',
            'sort_order' => fake()->numberBetween(1, 10),
            'active' => true,
        ];
    }
}
