<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\MerchantUser;
use App\Enums\UserType;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property UserType|null $user_type
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property \Illuminate\Support\Carbon|null $two_factor_confirmed_at
 */
class User extends Authenticatable
{
    use HasApiTokens;
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasRoles;
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'user_type', 'phone', 'last_login_at',
    ];

    protected $hidden = [
        'password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'user_type' => UserType::class,
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_confirmed_at !== null
            && array_key_exists('two_factor_secret', $this->attributes)
            && $this->attributes['two_factor_secret'] !== null;
    }

    /** @return BelongsToMany<Merchant, $this, MerchantUser> */
    public function merchants(): BelongsToMany
    {
        return $this->belongsToMany(Merchant::class, 'merchant_user')
            ->using(MerchantUser::class)
            ->withPivot(['is_owner', 'role'])
            ->withTimestamps();
    }

    public function isPlatformUser(): bool
    {
        return $this->user_type === UserType::Platform;
    }

    public function isMerchantUser(): bool
    {
        return $this->user_type === UserType::Merchant;
    }
}
