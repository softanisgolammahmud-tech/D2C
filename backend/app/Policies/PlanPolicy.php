<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Platform\Models\Plan;
use App\Models\User;

class PlanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformUser();
    }

    public function create(User $user): bool
    {
        return $user->isPlatformUser();
    }

    public function update(User $user, Plan $plan): bool
    {
        return $user->isPlatformUser();
    }
}
