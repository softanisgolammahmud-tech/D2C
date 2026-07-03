<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Merchant\Models\Store;
use App\Domain\Merchant\Models\StoreDomain;
use App\Enums\MerchantStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveStoreFromDomain
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = strtolower($request->getHost());
        $host = preg_replace('/:\d+$/', '', $host) ?? $host;

        $domain = StoreDomain::query()
            ->where('domain', $host)
            ->where('is_verified', true)
            ->with('store.merchant')
            ->first();

        if ($domain === null) {
            return response()->json(['success' => false, 'message' => 'Store not found'], 404);
        }

        /** @var Store $store */
        $store = $domain->store;

        if ($store->merchant?->status === MerchantStatus::Suspended) {
            return response()->json(['success' => false, 'message' => 'Store unavailable'], 410);
        }

        $request->attributes->set('store', $store);
        $request->attributes->set('merchant', $store->merchant);

        return $next($request);
    }
}
