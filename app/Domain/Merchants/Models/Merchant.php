<?php

declare(strict_types=1);

namespace App\Domain\Merchants\Models;

use App\Domain\Merchants\Enums\MerchantStatus;
use App\Domain\Orders\Models\Order;
use App\Domain\Wallet\Models\Wallet;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Merchant extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'merchants';

    protected $fillable = [
        'name',
        'phone',
        'status',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'status' => MerchantStatus::class,
            'is_demo' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(MerchantUser::class, 'merchant_id');
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'merchant_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'merchant_id');
    }

    public function isActive(): bool
    {
        return $this->status === MerchantStatus::ACTIVE;
    }
}
