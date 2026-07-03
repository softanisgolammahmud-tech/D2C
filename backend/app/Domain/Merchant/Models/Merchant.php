<?php

declare(strict_types=1);

namespace App\Domain\Merchant\Models;

use App\Domain\Platform\Models\Subscription;
use App\Enums\MerchantStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string|null $email
 * @property string|null $phone
 * @property MerchantStatus|null $status
 * @property string $currency
 * @property string $locale
 * @property array<string, mixed>|null $settings
 * @property \Illuminate\Support\Carbon|null $onboarded_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property MerchantUser|null $pivot
 */
class Merchant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'email', 'phone', 'status',
        'timezone', 'currency', 'locale', 'settings', 'onboarded_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => MerchantStatus::class,
            'settings' => 'array',
            'onboarded_at' => 'datetime',
        ];
    }

    /** @return HasMany<Store, $this> */
    public function stores(): HasMany
    {
        return $this->hasMany(Store::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'merchant_user')
            ->withPivot(['is_owner', 'role'])
            ->withTimestamps();
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** @return HasOne<Subscription, $this> */
    public function activeSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany();
    }
}
