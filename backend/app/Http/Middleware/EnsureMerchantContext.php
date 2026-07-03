<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Merchant\Models\Store;
use App\Enums\MerchantStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureMerchantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isMerchantUser()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $merchantId = (int) $request->header('X-Merchant-Id', $request->query('merchant_id', 0));

        if ($merchantId <= 0) {
            $merchantId = (int) $user->merchants()->value('merchants.id');
        }

        $merchant = $user->merchants()->where('merchants.id', $merchantId)->first();

        if ($merchant === null) {
            return response()->json(['success' => false, 'message' => 'Merchant access denied'], 403);
        }

        if ($merchant->status === MerchantStatus::Suspended) {
            return response()->json(['success' => false, 'message' => 'Merchant account suspended'], 403);
        }

        $storeId = (int) $request->header('X-Store-Id', '0');
        $store = null;

        if ($storeId > 0) {
            $store = Store::query()
                ->where('merchant_id', $merchant->id)
                ->whereKey($storeId)
                ->first();

            if ($store === null) {
                return response()->json(['success' => false, 'message' => 'Store access denied'], 403);
            }
        }

        $request->attributes->set('merchant', $merchant);
        $request->attributes->set('store', $store);

        return $next($request);
    }
}
