<?php

declare(strict_types=1);

namespace App\Domain\Payment\Support;

use App\Domain\Payment\Models\Payment;

final class PaymentInitiation
{
    public function __construct(
        public readonly Payment $payment,
        public readonly ?string $redirectUrl = null,
    ) {
    }
}
