<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Merchant\Models\MerchantUser;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class TeamMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $merchant = $this->merchants->first();
        $pivot = $merchant?->pivot;
        $role = $pivot instanceof MerchantUser
            ? ($pivot->role ?? ($pivot->is_owner ? 'merchant_owner' : 'merchant_staff'))
            : 'merchant_staff';

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $role,
            'is_owner' => $pivot instanceof MerchantUser ? $pivot->is_owner : false,
        ];
    }
}
