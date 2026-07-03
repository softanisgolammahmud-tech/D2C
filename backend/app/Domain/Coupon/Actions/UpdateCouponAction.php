<?php

declare(strict_types=1);

namespace App\Domain\Coupon\Actions;

use App\Domain\Coupon\Models\Coupon;
use Illuminate\Support\Arr;

class UpdateCouponAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Coupon $coupon, array $data): Coupon
    {
        if (array_key_exists('code', $data)) {
            $coupon->code = strtoupper(trim((string) $data['code']));
        }

        $coupon->fill(Arr::only($data, [
            'type', 'value', 'min_order_minor', 'max_uses',
            'starts_at', 'ends_at', 'is_active',
        ]));

        $coupon->save();

        return $coupon->fresh();
    }
}
