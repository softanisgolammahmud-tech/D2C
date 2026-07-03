<?php

declare(strict_types=1);

namespace App\Domain\Coupon\Repositories;

use App\Domain\Coupon\Models\Coupon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CouponRepository
{
    /** @return LengthAwarePaginator<int, Coupon> */
    public function paginateForMerchant(int $merchantId, int $perPage = 15): LengthAwarePaginator
    {
        return Coupon::query()
            ->where('merchant_id', $merchantId)
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForMerchant(int $merchantId, int $couponId): Coupon
    {
        return Coupon::query()
            ->where('merchant_id', $merchantId)
            ->whereKey($couponId)
            ->firstOrFail();
    }

    public function findByCode(int $merchantId, string $code): ?Coupon
    {
        return Coupon::query()
            ->where('merchant_id', $merchantId)
            ->where('code', strtoupper(trim($code)))
            ->first();
    }
}
