<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Repositories;

use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Eloquent\Collection;

class CategoryRepository
{
    /** @return Collection<int, Category> */
    public function listForMerchant(int $merchantId): Collection
    {
        return Category::query()
            ->where('merchant_id', $merchantId)
            ->with('children')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();
    }

    public function findForMerchant(int $merchantId, int $categoryId): Category
    {
        return Category::query()
            ->where('merchant_id', $merchantId)
            ->whereKey($categoryId)
            ->firstOrFail();
    }
}
