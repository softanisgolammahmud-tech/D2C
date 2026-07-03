<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Catalog\Models\Product;
use App\Models\User;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, Product $product): bool
    {
        return $this->belongsToMerchant($user, $product->merchant_id);
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function update(User $user, Product $product): bool
    {
        return $this->belongsToMerchant($user, $product->merchant_id);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->belongsToMerchant($user, $product->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
