<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Order\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, Order $order): bool
    {
        return $this->belongsToMerchant($user, $order->merchant_id);
    }

    public function update(User $user, Order $order): bool
    {
        return $this->belongsToMerchant($user, $order->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
