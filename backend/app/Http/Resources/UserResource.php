<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'user_type' => $this->user_type?->value,
            'phone' => $this->phone,
            'mfa_enabled' => $this->hasTwoFactorEnabled(),
            'merchants' => MerchantResource::collection($this->whenLoaded('merchants')),
        ];
    }
}
