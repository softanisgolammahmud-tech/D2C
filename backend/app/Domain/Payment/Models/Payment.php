<?php

declare(strict_types=1);

namespace App\Domain\Payment\Models;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Order;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $merchant_id
 * @property int $store_id
 * @property int $order_id
 * @property string $provider
 * @property PaymentMethod $method
 * @property PaymentStatus $status
 * @property int $amount_minor
 * @property string $currency
 * @property string|null $transaction_id
 * @property string|null $reference
 * @property string|null $idempotency_key
 * @property array<string, mixed>|null $gateway_payload
 * @property int|null $verified_by
 * @property Carbon|null $verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Payment extends Model
{
    protected $fillable = [
        'merchant_id',
        'store_id',
        'order_id',
        'provider',
        'method',
        'status',
        'amount_minor',
        'currency',
        'transaction_id',
        'reference',
        'idempotency_key',
        'gateway_payload',
        'verified_by',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount_minor' => 'integer',
            'gateway_payload' => 'array',
            'verified_at' => 'datetime',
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

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
