<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

final class TenantResolver
{
    public static function merchantId(Request $request): int
    {
        if ($request->attributes->has('merchant')) {
            return (int) $request->attributes->get('merchant')->id;
        }

        /** @var User|null $user */
        $user = $request->user();

        if ($user === null || ! $user->isMerchantUser()) {
            abort(403, 'Merchant context required');
        }

        $merchantId = (int) $request->header('X-Merchant-Id', $request->query('merchant_id', 0));

        if ($merchantId <= 0) {
            $merchantId = (int) $user->merchants()->value('merchants.id');
        }

        if (! $user->merchants()->where('merchants.id', $merchantId)->exists()) {
            abort(403, 'Merchant access denied');
        }

        return $merchantId;
    }
}
