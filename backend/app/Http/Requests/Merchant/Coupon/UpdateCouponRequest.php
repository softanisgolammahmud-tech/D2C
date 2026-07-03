<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Coupon;

use App\Enums\CouponType;
use App\Http\Requests\AppFormRequest;
use App\Support\MerchantContext;
use Illuminate\Validation\Rule;

class UpdateCouponRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('coupon')) ?? false;
    }

    public function rules(): array
    {
        $merchantId = MerchantContext::id($this);
        $couponId = $this->route('coupon')?->id;

        return [
            'code' => [
                'sometimes', 'string', 'max:50',
                Rule::unique('coupons', 'code')
                    ->where('merchant_id', $merchantId)
                    ->ignore($couponId),
            ],
            'type' => ['sometimes', Rule::enum(CouponType::class)],
            'value' => ['sometimes', 'integer', 'min:1'],
            'min_order_minor' => ['nullable', 'integer', 'min:0'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
