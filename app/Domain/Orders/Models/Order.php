<?php

declare(strict_types=1);

namespace App\Domain\Orders\Models;

use App\Domain\Catalog\Enums\ProductType;
use App\Domain\Catalog\Models\Product;
use App\Domain\Fulfillment\Models\CodeRevealLog;
use App\Domain\Fulfillment\Models\VoucherCode;
use App\Domain\Merchants\Models\Merchant;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Enums\OrderStatus;
use App\Domain\Providers\Models\Provider;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'orders';

    protected $fillable = [
        'order_number',
        'merchant_id',
        'merchant_user_id',
        'product_id',
        'status',
        'product_type',
        'merchant_cost',
        'currency',
        'input_payload',
        'idempotency_key',
        'selected_provider_id',
        'provider_reference',
        'is_demo',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'product_type' => ProductType::class,
            'merchant_cost' => 'string',
            'input_payload' => 'array',
            'is_demo' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function merchantUser(): BelongsTo
    {
        return $this->belongsTo(MerchantUser::class, 'merchant_user_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function selectedProvider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'selected_provider_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id')->orderBy('created_at', 'asc');
    }

    public function providerAttempts(): HasMany
    {
        return $this->hasMany(ProviderAttempt::class, 'order_id')->orderBy('attempt_number', 'asc');
    }

    public function voucherCode(): HasOne
    {
        return $this->hasOne(VoucherCode::class, 'order_id');
    }

    public function codeRevealLogs(): HasMany
    {
        return $this->hasMany(CodeRevealLog::class, 'order_id')->orderBy('created_at', 'desc');
    }

    public function costMoney(): Money
    {
        return Money::of($this->merchant_cost, $this->currency ?? 'EGP');
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function isSuccess(): bool
    {
        return $this->status === OrderStatus::SUCCESS;
    }

    public function isFailed(): bool
    {
        return $this->status === OrderStatus::FAILED;
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::PENDING;
    }

    public function isUnknown(): bool
    {
        return $this->status === OrderStatus::UNKNOWN;
    }
}
