<?php

declare(strict_types=1);

namespace App\Domain\Payment\Support;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;

final class CheckoutResult
{
    public function __construct(
        public readonly Order $order,
        public readonly ?Payment $payment = null,
        public readonly ?string $redirectUrl = null,
    ) {
    }
}
