<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Merchant\Models\Merchant;
use Illuminate\Http\Request;

final class MerchantContext
{
    public static function from(Request $request): Merchant
    {
        /** @var Merchant $merchant */
        $merchant = $request->attributes->get('merchant');

        return $merchant;
    }

    public static function id(Request $request): int
    {
        return TenantResolver::merchantId($request);
    }
}
