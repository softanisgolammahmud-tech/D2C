<?php

declare(strict_types=1);

namespace App\Domain\Team\Repositories;

use App\Domain\Team\Models\TeamInvite;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class TeamRepository
{
    /** @return Collection<int, TeamInvite> */
    public function pendingInvitesForMerchant(int $merchantId): Collection
    {
        return TeamInvite::query()
            ->where('merchant_id', $merchantId)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->get();
    }

    public function findInviteByToken(string $token): ?TeamInvite
    {
        return TeamInvite::query()
            ->where('token', $token)
            ->first();
    }

    /** @return Collection<int, User> */
    public function membersForMerchant(int $merchantId): Collection
    {
        return User::query()
            ->whereHas('merchants', fn ($q) => $q->where('merchants.id', $merchantId))
            ->with(['merchants' => fn ($q) => $q->where('merchants.id', $merchantId)])
            ->get();
    }
}
