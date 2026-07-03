<?php

declare(strict_types=1);

namespace App\Http\Requests\Store;

use App\Enums\OrderSource;
use App\Enums\PaymentMethod;
use Illuminate\Validation\Rule;

class StoreCheckoutRequest extends StoreCodOrderRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'payment' => ['required', 'array'],
            'payment.method' => ['required', Rule::in([
                PaymentMethod::Cod->value,
                PaymentMethod::BkashManual->value,
                PaymentMethod::SslCommerz->value,
            ])],
            'payment.bkash_trx_id' => [
                'required_if:payment.method,'.PaymentMethod::BkashManual->value,
                'nullable',
                'string',
                'max:50',
            ],
            'payment.bkash_sender_number' => [
                'required_if:payment.method,'.PaymentMethod::BkashManual->value,
                'nullable',
                'string',
                'max:30',
            ],
            'source' => ['nullable', Rule::in([
                OrderSource::LandingCod->value,
                OrderSource::CartCheckout->value,
            ])],
        ]);
    }
}
