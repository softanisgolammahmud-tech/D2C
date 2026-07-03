<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Services;

use App\Domain\Shipping\Models\ShippingZone;
use App\Domain\Shipping\Repositories\ShippingZoneRepository;
use Illuminate\Database\Eloquent\Collection;

class ShippingFeeResolver
{
    public function __construct(
        private readonly ShippingZoneRepository $shippingZoneRepository,
    ) {
    }

    public function resolve(int $merchantId, ?string $district): int
    {
        /** @var Collection<int, ShippingZone> $zones */
        $zones = $this->shippingZoneRepository->activeForMerchant($merchantId);

        if ($zones->isEmpty()) {
            return 0;
        }

        $normalizedDistrict = $this->normalizeDistrict($district);

        if ($normalizedDistrict !== '') {
            $matched = $zones->first(function (ShippingZone $zone) use ($normalizedDistrict): bool {
                if ($zone->is_default) {
                    return false;
                }

                return collect($zone->districts)
                    ->map(fn (string $d): string => $this->normalizeDistrict($d))
                    ->contains($normalizedDistrict);
            });

            if ($matched !== null) {
                return $matched->fee_minor;
            }
        }

        $defaultZone = $zones->firstWhere('is_default', true);

        return $defaultZone !== null ? $defaultZone->fee_minor : 0;
    }

    public function hasZones(int $merchantId): bool
    {
        return $this->shippingZoneRepository->activeForMerchant($merchantId)->isNotEmpty();
    }

    private function normalizeDistrict(?string $district): string
    {
        if ($district === null) {
            return '';
        }

        return mb_strtolower(trim($district));
    }
}
