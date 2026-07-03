<?php

declare(strict_types=1);

namespace App\Domain\Team\Actions;

use App\Domain\Team\Models\TeamInvite;
use App\Enums\MerchantTeamRole;
use App\Models\User;
use App\Notifications\TeamInviteNotification;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InviteTeamMemberAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $merchantId, User $inviter, array $data): TeamInvite
    {
        $email = mb_strtolower(trim((string) Arr::get($data, 'email')));
        $role = MerchantTeamRole::from((string) Arr::get($data, 'role', MerchantTeamRole::Staff->value));

        $existingMember = User::query()
            ->where('email', $email)
            ->whereHas('merchants', fn ($q) => $q->where('merchants.id', $merchantId))
            ->exists();

        if ($existingMember) {
            throw new HttpException(422, 'This user is already a team member.');
        }

        $pendingInvite = TeamInvite::query()
            ->where('merchant_id', $merchantId)
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->exists();

        if ($pendingInvite) {
            throw new HttpException(422, 'An invite is already pending for this email.');
        }

        $invite = TeamInvite::query()->create([
            'merchant_id' => $merchantId,
            'email' => $email,
            'role' => $role,
            'token' => Str::random(48),
            'expires_at' => now()->addDays(7),
            'invited_by' => $inviter->id,
        ]);

        Notification::route('mail', $email)
            ->notify(new TeamInviteNotification($invite));

        return $invite;
    }
}
