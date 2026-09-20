<?php

declare(strict_types=1);

namespace App\Domain\Providers\Models;

use App\Domain\Providers\Enums\CircuitState;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProviderHealthMetric extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'provider_health_metrics';

    protected $fillable = [
        'provider_id',
        'success_rate_rolling',
        'latency_ms_p50',
        'latency_ms_p95',
        'balance_snapshot',
        'circuit_state',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'success_rate_rolling' => 'string',
            'latency_ms_p50' => 'integer',
            'latency_ms_p95' => 'integer',
            'balance_snapshot' => 'string',
            'circuit_state' => CircuitState::class,
            'calculated_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }
}
