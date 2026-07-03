<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Funnel\Models\PageTemplate;
use App\Models\User;

class PageTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isPlatformUser();
    }

    public function create(User $user): bool
    {
        return $user->isPlatformUser();
    }

    public function update(User $user, PageTemplate $template): bool
    {
        return $user->isPlatformUser();
    }
}
