<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Models;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Order;
use App\Enums\ShipmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property int $store_id
 * @property int $order_id
 * @property string $courier_provider
 * @property string|null $tracking_code
 * @property ShipmentStatus $status
 * @property array<string, mixed>|null $raw_payload
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Shipment extends Model
{
    protected $fillable = [
        'merchant_id',
        'store_id',
        'order_id',
        'courier_provider',
        'tracking_code',
        'status',
        'raw_payload',
    ];

    protected function casts(): array
    {
        return [
            'status' => ShipmentStatus::class,
            'raw_payload' => 'array',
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

    /** @return BelongsTo<Order, $this> */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
