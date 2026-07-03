<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Payments;

use App\Domain\Payment\Models\Payment;
use App\Http\Requests\AppFormRequest;

class VerifyPaymentRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        /** @var Payment|null $payment */
        $payment = $this->route('payment');

        return $payment !== null && ($this->user()?->can('verify', $payment) ?? false);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
