<?php

declare(strict_types=1);

namespace App\Domain\Team\Actions;

use App\Domain\Merchant\Models\MerchantUser;
use App\Enums\MerchantTeamRole;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class RemoveTeamMemberAction
{
    public function execute(int $merchantId, int $userId): void
    {
        $user = User::query()
            ->whereHas('merchants', fn ($q) => $q->where('merchants.id', $merchantId))
            ->whereKey($userId)
            ->firstOrFail();

        $merchant = $user->merchants()->where('merchants.id', $merchantId)->first();
        $pivot = $merchant?->pivot;
        $role = $pivot instanceof MerchantUser
            ? ($pivot->role ?? ($pivot->is_owner ? MerchantTeamRole::Owner->value : MerchantTeamRole::Staff->value))
            : MerchantTeamRole::Staff->value;

        if ($role === MerchantTeamRole::Owner->value) {
            $ownerCount = DB::table('merchant_user')
                ->where('merchant_id', $merchantId)
                ->where(function ($q): void {
                    $q->where('role', MerchantTeamRole::Owner->value)
                        ->orWhere('is_owner', true);
                })
                ->count();

            if ($ownerCount <= 1) {
                throw new HttpException(422, 'Cannot remove the last owner.');
            }
        }

        $user->merchants()->detach($merchantId);
    }
}
