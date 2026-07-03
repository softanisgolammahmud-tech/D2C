<?php

declare(strict_types=1);

namespace App\Enums;

enum PaymentMethod: string
{
    case Cod = 'cod';
    case SslCommerz = 'sslcommerz';
    case BkashManual = 'bkash_manual';
    case NagadManual = 'nagad_manual';
}
