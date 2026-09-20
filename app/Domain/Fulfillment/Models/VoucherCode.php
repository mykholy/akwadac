<?php

declare(strict_types=1);

namespace App\Domain\Fulfillment\Models;

use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Models\Order;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherCode extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'voucher_codes';

    protected $fillable = [
        'order_id',
        'code_encrypted',
        'serial_encrypted',
        'expiry_at',
        'revealed_at',
        'first_revealed_by',
    ];

    protected function casts(): array
    {
        return [
            'code_encrypted' => 'encrypted',
            'serial_encrypted' => 'encrypted',
            'expiry_at' => 'datetime',
            'revealed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function firstRevealedBy(): BelongsTo
    {
        return $this->belongsTo(MerchantUser::class, 'first_revealed_by');
    }

    public function isRevealed(): bool
    {
        return $this->revealed_at !== null;
    }
}
