<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Integration\Models\MerchantIntegration;
use App\Models\User;

class MerchantIntegrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, MerchantIntegration $integration): bool
    {
        return $this->belongsToMerchant($user, $integration->merchant_id);
    }

    public function create(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function update(User $user, MerchantIntegration $integration): bool
    {
        return $this->belongsToMerchant($user, $integration->merchant_id);
    }

    public function delete(User $user, MerchantIntegration $integration): bool
    {
        return $this->belongsToMerchant($user, $integration->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
