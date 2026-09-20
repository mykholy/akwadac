<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Catalog\Models\Brand;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Brand>
 */
class BrandFactory extends Factory
{
    protected $model = Brand::class;

    public function definition(): array
    {
        $name = fake()->unique()->randomElement([
            'PUBG Mobile',
            'Free Fire',
            'iTunes',
            'Google Play',
            'PlayStation',
            'Xbox',
            'Vodafone Cash',
        ]);

        return [
            'name' => $name,
            'slug' => Str::slug($name.'-'.fake()->unique()->numberBetween(1, 9999)),
            'image' => '/images/brands/'.Str::slug($name).'.png',
            'active' => true,
        ];
    }
}
