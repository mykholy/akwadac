<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Orders\Models\Order;
use App\Domain\Pricing\Models\PricingRule;
use App\Domain\Providers\Models\ProviderProduct;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'brand_id',
        'name_ar',
        'name_en',
        'slug',
        'product_type',
        'country_code',
        'face_value',
        'face_currency',
        'image',
        'active',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'face_value' => 'string',
            'active' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function providerProducts(): HasMany
    {
        return $this->hasMany(ProviderProduct::class, 'product_id');
    }

    public function pricingRules(): HasMany
    {
        return $this->hasMany(PricingRule::class, 'product_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'product_id');
    }

    public function isVoucher(): bool
    {
        return $this->product_type === ProductType::VOUCHER;
    }

    public function isDirectTopup(): bool
    {
        return $this->product_type === ProductType::DIRECT_TOPUP;
    }

    public function faceValueMoney(): ?Money
    {
        if ($this->face_value === null) {
            return null;
        }

        return Money::of($this->face_value, $this->face_currency ?? 'EGP');
    }
}
