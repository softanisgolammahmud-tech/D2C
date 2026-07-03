<?php

declare(strict_types=1);

namespace App\Domain\Team\Actions;

use App\Domain\Team\Models\TeamInvite;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RevokeTeamInviteAction
{
    public function execute(TeamInvite $invite): void
    {
        if ($invite->accepted_at !== null) {
            throw new HttpException(422, 'Cannot revoke an accepted invite.');
        }

        $invite->delete();
    }
}
