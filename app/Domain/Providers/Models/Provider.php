<?php

declare(strict_types=1);

namespace App\Domain\Providers\Models;

use App\Domain\Orders\Models\ProviderAttempt;
use App\Domain\Providers\Enums\ProviderEnvironment;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Provider extends Model
{
    use HasFactory;
    use HasUlids;

    protected $table = 'providers';

    protected $fillable = [
        'code',
        'name',
        'environment',
        'active',
        'manual_priority',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'environment' => ProviderEnvironment::class,
            'active' => 'boolean',
            'manual_priority' => 'integer',
            'config' => 'array',
        ];
    }

    public function providerProducts(): HasMany
    {
        return $this->hasMany(ProviderProduct::class, 'provider_id');
    }

    public function healthMetrics(): HasMany
    {
        return $this->hasMany(ProviderHealthMetric::class, 'provider_id');
    }

    public function latestHealthMetric(): HasOne
    {
        return $this->hasOne(ProviderHealthMetric::class, 'provider_id')->latestOfMany('calculated_at');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ProviderAttempt::class, 'provider_id');
    }

    public function isDemo(): bool
    {
        return $this->environment === ProviderEnvironment::DEMO;
    }
}
