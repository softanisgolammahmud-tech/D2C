<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

class AnalyticsPolicy
{
    public function viewSummary(User $user): bool
    {
        return $user->isMerchantUser();
    }
}
