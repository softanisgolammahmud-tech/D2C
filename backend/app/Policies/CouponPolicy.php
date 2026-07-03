<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Coupon\Models\Coupon;
use App\Models\User;

class CouponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, Coupon $coupon): bool
    {
        return $this->belongsToMerchant($user, $coupon->merchant_id);
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function update(User $user, Coupon $coupon): bool
    {
        return $this->belongsToMerchant($user, $coupon->merchant_id);
    }

    public function delete(User $user, Coupon $coupon): bool
    {
        return $this->belongsToMerchant($user, $coupon->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
