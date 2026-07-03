<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Team\Models\TeamInvite;
use App\Models\User;

class TeamPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function invite(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function revokeInvite(User $user, TeamInvite $invite): bool
    {
        return $this->belongsToMerchant($user, $invite->merchant_id);
    }

    public function removeMember(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function remove(User $user): bool
    {
        return $this->removeMember($user);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
