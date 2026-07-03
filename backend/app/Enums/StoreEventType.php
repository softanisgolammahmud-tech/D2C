<?php

declare(strict_types=1);

namespace App\Enums;

enum StoreEventType: string
{
    case PageView = 'page_view';
    case AddToCart = 'add_to_cart';
    case InitiateCheckout = 'initiate_checkout';
    case Purchase = 'purchase';
}
