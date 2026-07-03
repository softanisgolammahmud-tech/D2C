<?php

declare(strict_types=1);

namespace App\Domain\Payment\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class PaymentGatewayNotConfiguredException extends HttpException
{
    public function __construct(string $provider)
    {
        parent::__construct(422, "The {$provider} payment gateway is not configured. Choose another payment method.");
    }
}
