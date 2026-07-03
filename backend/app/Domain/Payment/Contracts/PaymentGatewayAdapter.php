<?php

declare(strict_types=1);

namespace App\Domain\Payment\Contracts;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Support\PaymentInitiation;
use App\Enums\PaymentMethod;

interface PaymentGatewayAdapter
{
    public function method(): PaymentMethod;

    /**
     * Create the payment record for the order and, when the provider is a
     * redirect gateway, the checkout session the customer is sent to.
     *
     * @param  array<string, mixed>  $paymentInput  validated `payment.*` checkout input
     */
    public function initiate(Order $order, array $paymentInput): PaymentInitiation;
}
