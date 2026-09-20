<?php

declare(strict_types=1);

namespace App\Domain\Pricing\Models;

use App\Domain\Catalog\Models\Product;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Pricing\Enums\MarkupType;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PricingRule extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'pricing_rules';

    protected $fillable = [
        'product_id',
        'merchant_id',
        'markup_type',
        'markup_value',
        'suggested_retail_markup',
        'priority',
        'active',
    ];

    protected function casts(): array
    {
        return [
            'markup_type' => MarkupType::class,
            'markup_value' => 'string',
            'suggested_retail_markup' => 'string',
            'priority' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function isFixed(): bool
    {
        return $this->markup_type === MarkupType::FIXED;
    }

    public function isPercentage(): bool
    {
        return $this->markup_type === MarkupType::PERCENTAGE;
    }
}
