<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Actions;

use App\Domain\Shipping\Models\ShippingZone;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateShippingZoneAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(ShippingZone $zone, array $data): ShippingZone
    {
        return DB::transaction(function () use ($zone, $data): ShippingZone {
            if (Arr::get($data, 'is_default') === true) {
                ShippingZone::query()
                    ->where('merchant_id', $zone->merchant_id)
                    ->whereKeyNot($zone->id)
                    ->update(['is_default' => false]);
            }

            $zone->fill(Arr::only($data, [
                'name', 'districts', 'fee_minor', 'is_default', 'is_active',
            ]));
            $zone->save();

            return $zone->fresh();
        });
    }
}
