<?php

declare(strict_types=1);

namespace App\Domain\Order\Models;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Payment\Models\Payment;
use App\Domain\Shipping\Models\Shipment;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property int $store_id
 * @property int $customer_id
 * @property int|null $coupon_id
 * @property OrderStatus $status
 * @property PaymentStatus $payment_status
 * @property PaymentMethod $payment_method
 * @property OrderSource $source
 * @property int $subtotal_minor
 * @property int $shipping_minor
 * @property int $discount_minor
 * @property int $total_minor
 * @property string $currency
 * @property string|null $notes
 * @property array<string, mixed>|null $attribution_snapshot
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Order extends Model
{
    protected $fillable = [
        'merchant_id',
        'store_id',
        'customer_id',
        'coupon_id',
        'status',
        'payment_status',
        'payment_method',
        'source',
        'subtotal_minor',
        'shipping_minor',
        'discount_minor',
        'total_minor',
        'currency',
        'notes',
        'attribution_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_method' => PaymentMethod::class,
            'source' => OrderSource::class,
            'subtotal_minor' => 'integer',
            'shipping_minor' => 'integer',
            'discount_minor' => 'integer',
            'total_minor' => 'integer',
            'attribution_snapshot' => 'array',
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

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return HasMany<OrderItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /** @return HasOne<Payment, $this> */
    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** @return HasMany<Shipment, $this> */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /** @return HasOne<Shipment, $this> */
    public function latestShipment(): HasOne
    {
        return $this->hasOne(Shipment::class)->latestOfMany();
    }
}
