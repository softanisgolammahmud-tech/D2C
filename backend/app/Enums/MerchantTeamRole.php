<?php

declare(strict_types=1);

namespace App\Enums;

enum MerchantTeamRole: string
{
    case Owner = 'merchant_owner';
    case Staff = 'merchant_staff';
}
