<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Merchant\Models\Merchant;
use App\Models\User;

class MerchantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformUser();
    }

    public function view(User $user, Merchant $merchant): bool
    {
        return $user->isPlatformUser();
    }

    public function create(User $user): bool
    {
        return $user->isPlatformUser();
    }

    public function update(User $user, Merchant $merchant): bool
    {
        return $user->isPlatformUser();
    }
}
