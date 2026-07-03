<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Actions;

use App\Domain\Shipping\Models\ShippingZone;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateShippingZoneAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $merchantId, array $data): ShippingZone
    {
        return DB::transaction(function () use ($merchantId, $data): ShippingZone {
            $isDefault = (bool) Arr::get($data, 'is_default', false);

            if ($isDefault) {
                ShippingZone::query()
                    ->where('merchant_id', $merchantId)
                    ->update(['is_default' => false]);
            }

            return ShippingZone::query()->create([
                'merchant_id' => $merchantId,
                'name' => Arr::get($data, 'name'),
                'districts' => Arr::get($data, 'districts', []),
                'fee_minor' => (int) Arr::get($data, 'fee_minor', 0),
                'is_default' => $isDefault,
                'is_active' => (bool) Arr::get($data, 'is_active', true),
            ]);
        });
    }
}
