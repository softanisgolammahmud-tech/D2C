<?php

declare(strict_types=1);

namespace App\Domain\Integration\Models;

use App\Domain\Merchant\Models\Merchant;
use App\Enums\IntegrationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property IntegrationType $type
 * @property array<string, mixed> $config
 * @property bool $is_enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class MerchantIntegration extends Model
{
    protected $fillable = [
        'merchant_id',
        'type',
        'config',
        'is_enabled',
    ];

    protected function casts(): array
    {
        return [
            'type' => IntegrationType::class,
            'config' => 'array',
            'is_enabled' => 'boolean',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }
}
