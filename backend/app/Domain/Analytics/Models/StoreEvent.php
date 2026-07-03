<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Models;

use App\Domain\Catalog\Models\Product;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Enums\StoreEventType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property int $store_id
 * @property StoreEventType $event_type
 * @property string $session_id
 * @property string|null $page_slug
 * @property int|null $product_id
 * @property array<string, mixed>|null $metadata
 * @property Carbon|null $created_at
 */
class StoreEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'merchant_id',
        'store_id',
        'event_type',
        'session_id',
        'page_slug',
        'product_id',
        'metadata',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'event_type' => StoreEventType::class,
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Merchant, $this> */
    public function merchant(): BelongsTo
    {
        return $this->belongsTo(Merchant::class);
    }

    /** @return BelongsTo<Store, $this> */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /** @return BelongsTo<Product, $this> */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
