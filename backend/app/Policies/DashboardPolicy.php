<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class DashboardPolicy
{
    public function view(User $user): bool
    {
        return $user->isMerchantUser();
    }
}
