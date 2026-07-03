<?php

declare(strict_types=1);

namespace App\Domain\Coupon\Actions;

use App\Domain\Coupon\Models\Coupon;
use Illuminate\Support\Arr;

class CreateCouponAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $merchantId, array $data): Coupon
    {
        return Coupon::query()->create([
            'merchant_id' => $merchantId,
            'code' => strtoupper(trim((string) Arr::get($data, 'code'))),
            'type' => Arr::get($data, 'type'),
            'value' => (int) Arr::get($data, 'value'),
            'min_order_minor' => (int) Arr::get($data, 'min_order_minor', 0),
            'max_uses' => Arr::get($data, 'max_uses'),
            'starts_at' => Arr::get($data, 'starts_at'),
            'ends_at' => Arr::get($data, 'ends_at'),
            'is_active' => (bool) Arr::get($data, 'is_active', true),
        ]);
    }
}
