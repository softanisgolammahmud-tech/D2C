<?php

declare(strict_types=1);

namespace App\Domain\Team\Actions;

use App\Domain\Team\Models\TeamInvite;
use App\Enums\MerchantTeamRole;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AcceptTeamInviteAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(string $token, array $data = []): User
    {
        $invite = TeamInvite::query()
            ->where('token', $token)
            ->first();

        if ($invite === null) {
            throw new HttpException(404, 'Invite not found.');
        }

        if ($invite->accepted_at !== null) {
            throw new HttpException(422, 'This invite has already been accepted.');
        }

        if ($invite->expires_at->isPast()) {
            throw new HttpException(422, 'This invite has expired.');
        }

        return DB::transaction(function () use ($invite, $data): User {
            $user = User::query()->where('email', $invite->email)->first();

            if ($user === null) {
                $name = (string) ($data['name'] ?? explode('@', $invite->email)[0]);
                $password = (string) ($data['password'] ?? Str::random(16));

                $user = User::query()->create([
                    'name' => $name,
                    'email' => $invite->email,
                    'password' => Hash::make($password),
                    'user_type' => UserType::Merchant,
                ]);
            }

            $alreadyMember = $user->merchants()
                ->where('merchants.id', $invite->merchant_id)
                ->exists();

            if (! $alreadyMember) {
                $user->merchants()->attach($invite->merchant_id, [
                    'is_owner' => $invite->role === MerchantTeamRole::Owner,
                    'role' => $invite->role->value,
                ]);
            }

            $invite->accepted_at = now();
            $invite->save();

            return $user;
        });
    }
}
