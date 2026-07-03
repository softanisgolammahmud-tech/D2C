<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Order\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, Customer $customer): bool
    {
        return $this->belongsToMerchant($user, $customer->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
