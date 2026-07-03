<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Shipping\Models\ShippingZone;
use App\Models\User;

class ShippingZonePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, ShippingZone $zone): bool
    {
        return $this->belongsToMerchant($user, $zone->merchant_id);
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function update(User $user, ShippingZone $zone): bool
    {
        return $this->belongsToMerchant($user, $zone->merchant_id);
    }

    public function delete(User $user, ShippingZone $zone): bool
    {
        return $this->belongsToMerchant($user, $zone->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
