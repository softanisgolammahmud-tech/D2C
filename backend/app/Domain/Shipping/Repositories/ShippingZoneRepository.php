<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Repositories;

use App\Domain\Shipping\Models\ShippingZone;
use Illuminate\Database\Eloquent\Collection;

class ShippingZoneRepository
{
    /** @return Collection<int, ShippingZone> */
    public function listForMerchant(int $merchantId): Collection
    {
        return ShippingZone::query()
            ->where('merchant_id', $merchantId)
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();
    }

    public function findForMerchant(int $merchantId, int $zoneId): ShippingZone
    {
        return ShippingZone::query()
            ->where('merchant_id', $merchantId)
            ->whereKey($zoneId)
            ->firstOrFail();
    }

    /** @return Collection<int, ShippingZone> */
    public function activeForMerchant(int $merchantId): Collection
    {
        return ShippingZone::query()
            ->where('merchant_id', $merchantId)
            ->where('is_active', true)
            ->get();
    }
}
