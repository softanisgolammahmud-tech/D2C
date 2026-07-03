<?php

declare(strict_types=1);

namespace App\Domain\Platform\Repositories;

use App\Domain\Catalog\Models\Product;
use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Order\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class MerchantAccountRepository
{
    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Merchant>
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Merchant::query()
            ->with('activeSubscription.plan')
            ->withCount(['stores', 'users']);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->latest()->paginate($perPage);
    }

    public function findWithDetail(int $merchantId): Merchant
    {
        return Merchant::query()
            ->with(['stores.domains', 'activeSubscription.plan', 'users'])
            ->withCount(['stores', 'users'])
            ->whereKey($merchantId)
            ->firstOrFail();
    }

    /**
     * @return array{products: int, orders: int, funnel_pages: int}
     */
    public function usageCounts(int $merchantId): array
    {
        return [
            'products' => Product::query()->where('merchant_id', $merchantId)->count(),
            'orders' => Order::query()->where('merchant_id', $merchantId)->count(),
            'funnel_pages' => FunnelPage::query()->where('merchant_id', $merchantId)->count(),
        ];
    }
}
