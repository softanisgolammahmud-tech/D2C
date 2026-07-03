<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Models;

use App\Domain\Merchant\Models\Merchant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property string $name
 * @property array<int, string> $districts
 * @property int $fee_minor
 * @property bool $is_default
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class ShippingZone extends Model
{
    protected $fillable = [
        'merchant_id',
        'name',
        'districts',
        'fee_minor',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'districts' => 'array',
            'fee_minor' => 'integer',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
