<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Shipping;

use App\Domain\Shipping\Models\ShippingZone;
use App\Http\Requests\AppFormRequest;

class StoreShippingZoneRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ShippingZone::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'districts' => ['nullable', 'array'],
            'districts.*' => ['string', 'max:100'],
            'fee_minor' => ['required', 'integer', 'min:0'],
            'is_default' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
