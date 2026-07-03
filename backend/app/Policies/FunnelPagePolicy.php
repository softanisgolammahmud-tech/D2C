<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Funnel\Models\FunnelPage;
use App\Models\User;

class FunnelPagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, FunnelPage $funnelPage): bool
    {
        return $this->belongsToMerchant($user, $funnelPage->merchant_id);
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function update(User $user, FunnelPage $funnelPage): bool
    {
        return $this->belongsToMerchant($user, $funnelPage->merchant_id);
    }

    public function delete(User $user, FunnelPage $funnelPage): bool
    {
        return $this->belongsToMerchant($user, $funnelPage->merchant_id);
    }

    public function publish(User $user, FunnelPage $funnelPage): bool
    {
        return $this->belongsToMerchant($user, $funnelPage->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
