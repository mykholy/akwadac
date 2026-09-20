<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Models;

use App\Domain\Merchants\Models\Merchant;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wallet extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'wallets';

    protected $fillable = [
        'merchant_id',
        'currency',
        'available_balance',
        'reserved_balance',
    ];

    protected function casts(): array
    {
        return [
            'available_balance' => 'string',
            'reserved_balance' => 'string',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class, 'wallet_id')->orderBy('created_at', 'desc');
    }

    public function availableBalanceMoney(): Money
    {
        return Money::of($this->available_balance ?? '0.000000', $this->currency ?? 'EGP');
    }

    public function reservedBalanceMoney(): Money
    {
        return Money::of($this->reserved_balance ?? '0.000000', $this->currency ?? 'EGP');
    }

    public function totalBalanceMoney(): Money
    {
        return $this->availableBalanceMoney()->add($this->reservedBalanceMoney());
    }
}
