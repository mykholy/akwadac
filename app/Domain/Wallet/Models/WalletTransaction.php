<?php

declare(strict_types=1);

namespace App\Domain\Wallet\Models;

use App\Domain\Wallet\Enums\WalletTransactionType;
use App\Domain\Wallet\ValueObjects\Money;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

class WalletTransaction extends Model
{
    use HasFactory;
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'wallet_transactions';

    protected $fillable = [
        'wallet_id',
        'type',
        'amount',
        'currency',
        'reference_type',
        'reference_id',
        'balance_available_after',
        'balance_reserved_after',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => WalletTransactionType::class,
            'amount' => 'string',
            'balance_available_after' => 'string',
            'balance_reserved_after' => 'string',
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public static function booted(): void
    {
        static::updating(function () {
            throw new RuntimeException('Wallet transactions are immutable and cannot be updated.');
        });

        static::deleting(function () {
            throw new RuntimeException('Wallet transactions are immutable and cannot be deleted.');
        });
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class, 'wallet_id');
    }

    public function amountMoney(): Money
    {
        return Money::of($this->amount, $this->currency);
    }

    public function availableAfterMoney(): Money
    {
        return Money::of($this->balance_available_after, $this->currency);
    }

    public function reservedAfterMoney(): Money
    {
        return Money::of($this->balance_reserved_after, $this->currency);
    }
}
