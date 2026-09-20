<?php

declare(strict_types=1);

namespace App\Domain\Providers\Models;

use App\Domain\Catalog\Models\Product;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderProduct extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'provider_products';

    protected $fillable = [
        'provider_id',
        'product_id',
        'provider_sku',
        'provider_cost',
        'cost_currency',
        'available',
        'provider_metadata',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'provider_cost' => 'string',
            'available' => 'boolean',
            'provider_metadata' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function costMoney(): Money
    {
        return Money::of($this->provider_cost, $this->cost_currency ?? 'EGP');
    }
}
