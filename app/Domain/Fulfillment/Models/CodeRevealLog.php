<?php

declare(strict_types=1);

namespace App\Domain\Fulfillment\Models;

use App\Domain\Fulfillment\Enums\RevealAction;
use App\Domain\Merchants\Models\MerchantUser;
use App\Domain\Orders\Models\Order;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodeRevealLog extends Model
{
    use HasFactory;
    use HasUlids;

    public const UPDATED_AT = null;

    protected $table = 'code_reveal_logs';

    protected $fillable = [
        'order_id',
        'merchant_user_id',
        'action',
        'device_metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'action' => RevealAction::class,
            'device_metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function merchantUser(): BelongsTo
    {
        return $this->belongsTo(MerchantUser::class, 'merchant_user_id');
    }
}
