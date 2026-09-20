<?php

declare(strict_types=1);

namespace App\Domain\Merchants\Models;

use App\Domain\Fulfillment\Models\CodeRevealLog;
use App\Domain\Merchants\Enums\MerchantUserRole;
use App\Domain\Orders\Models\Order;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class MerchantUser extends Authenticatable
{
    use HasFactory;
    use HasUlids;
    use Notifiable;

    protected $table = 'merchant_users';

    protected $fillable = [
        'merchant_id',
        'name',
        'phone',
        'password',
        'role',
        'pin_hash',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'pin_hash',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => MerchantUserRole::class,
            'last_login_at' => 'datetime',
        ];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class, 'merchant_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'merchant_user_id');
    }

    public function codeRevealLogs(): HasMany
    {
        return $this->hasMany(CodeRevealLog::class, 'merchant_user_id');
    }

    public function isOwner(): bool
    {
        return $this->role === MerchantUserRole::OWNER;
    }

    public function isStaff(): bool
    {
        return $this->role === MerchantUserRole::STAFF;
    }
}
