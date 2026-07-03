<?php

declare(strict_types=1);

namespace App\Enums;

enum OrderSource: string
{
    case LandingCod = 'landing_cod';
    case CartCheckout = 'cart_checkout';
    case WhatsappLead = 'whatsapp_lead';
    case Manual = 'manual';
}
