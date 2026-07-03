<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Repositories;

use App\Domain\Funnel\Models\FunnelPage;
use App\Enums\PageStatus;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class FunnelPageRepository
{
    /** @return Builder<FunnelPage> */
    public function queryForMerchant(int $merchantId): Builder
    {
        return FunnelPage::query()->where('merchant_id', $merchantId);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, FunnelPage>
     */
    public function paginateForMerchant(int $merchantId, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = $this->queryForMerchant($merchantId)->with('store');

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['store_id'])) {
            $query->where('store_id', (int) $filters['store_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function findForMerchant(int $merchantId, int $pageId): FunnelPage
    {
        return $this->queryForMerchant($merchantId)
            ->with(['store', 'publishedVersion'])
            ->whereKey($pageId)
            ->firstOrFail();
    }

    public function findPublishedForStore(int $storeId, string $slug): FunnelPage
    {
        return FunnelPage::query()
            ->where('store_id', $storeId)
            ->where('slug', $slug)
            ->where('status', PageStatus::Published)
            ->whereNotNull('published_version_id')
            ->with('publishedVersion')
            ->firstOrFail();
    }

    public function slugExistsInStore(int $storeId, string $slug, ?int $ignorePageId = null): bool
    {
        return FunnelPage::query()
            ->where('store_id', $storeId)
            ->where('slug', $slug)
            ->when($ignorePageId !== null, fn (Builder $q) => $q->whereKeyNot($ignorePageId))
            ->exists();
    }
}
