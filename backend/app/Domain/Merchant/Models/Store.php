<?php

declare(strict_types=1);

namespace App\Domain\Merchant\Models;

use App\Enums\StoreStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property StoreStatus $status
 */
class Store extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id', 'name', 'slug', 'status', 'branding', 'settings',
    ];

    protected function casts(): array
    {
        return [
            'status' => StoreStatus::class,
            'branding' => 'array',
            'settings' => 'array',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return HasMany<StoreDomain, $this> */
    public function domains(): HasMany
    {
        return $this->hasMany(StoreDomain::class);
    }
}
