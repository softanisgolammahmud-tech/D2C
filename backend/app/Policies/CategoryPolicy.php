<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Catalog\Models\Category;
use App\Models\User;

class CategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, Category $category): bool
    {
        return $this->belongsToMerchant($user, $category->merchant_id);
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function update(User $user, Category $category): bool
    {
        return $this->belongsToMerchant($user, $category->merchant_id);
    }

    public function delete(User $user, Category $category): bool
    {
        return $this->belongsToMerchant($user, $category->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
