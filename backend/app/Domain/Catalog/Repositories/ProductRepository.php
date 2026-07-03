<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Repositories;

use App\Domain\Catalog\Models\Product;
use App\Support\TenantCache;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class ProductRepository
{
    /** @return Builder<Product> */
    public function queryForMerchant(int $merchantId): Builder
    {
        return Product::query()->where('merchant_id', $merchantId);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginateForMerchant(int $merchantId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->queryForMerchant($merchantId)
            ->with(['variants', 'images', 'categories']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('categories', fn (Builder $q) => $q->where('categories.id', $filters['category_id']));
        }

        return $query->latest()->paginate($perPage);
    }

    public function findForMerchant(int $merchantId, int $productId): Product
    {
        return $this->queryForMerchant($merchantId)
            ->with(['variants', 'images', 'categories'])
            ->whereKey($productId)
            ->firstOrFail();
    }

    public function findBySlugForMerchant(int $merchantId, string $slug): Product
    {
        return $this->queryForMerchant($merchantId)
            ->with(['variants', 'images', 'categories'])
            ->where('slug', $slug)
            ->firstOrFail();
    }

    /** @return LengthAwarePaginator<int, Product> */
    public function activeForStorefront(int $merchantId, int $perPage = 20): LengthAwarePaginator
    {
        $cacheKey = TenantCache::tenantCacheKey((string) $merchantId, "products:active:page:{$perPage}");

        /** @var LengthAwarePaginator<int, Product> */
        return Cache::remember($cacheKey, 120, fn (): LengthAwarePaginator => $this->queryForMerchant($merchantId)
            ->where('status', 'active')
            ->with(['variants', 'images'])
            ->latest()
            ->paginate($perPage));
    }
}
