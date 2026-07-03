<?php

declare(strict_types=1);

namespace App\Support;

final class TenantCache
{
    public static function tenantCacheKey(string $merchantId, string $key): string
    {
        return "merchant:{$merchantId}:{$key}";
    }
}
