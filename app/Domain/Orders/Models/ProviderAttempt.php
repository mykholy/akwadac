<?php

declare(strict_types=1);

namespace App\Domain\Orders\Models;

use App\Domain\Providers\Enums\ProviderAttemptStatus;
use App\Domain\Providers\Models\Provider;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderAttempt extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'provider_attempts';

    protected $fillable = [
        'order_id',
        'provider_id',
        'attempt_number',
        'status',
        'provider_reference',
        'request_fingerprint',
        'started_at',
        'finished_at',
        'latency_ms',
        'error_code',
        'error_message_sanitized',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'attempt_number' => 'integer',
            'status' => ProviderAttemptStatus::class,
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'latency_ms' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }
}
