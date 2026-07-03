<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Shipping;

use App\Domain\Shipping\Models\ShippingZone;
use App\Http\Requests\AppFormRequest;

class UpdateShippingZoneRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        /** @var ShippingZone $zone */
        $zone = $this->route('zone');

        return $this->user()?->can('update', $zone) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'districts' => ['nullable', 'array'],
            'districts.*' => ['string', 'max:100'],
            'fee_minor' => ['sometimes', 'integer', 'min:0'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
