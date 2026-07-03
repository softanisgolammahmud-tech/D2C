<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Merchant\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Merchant */
class PlatformMerchantResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status?->value,
            'currency' => $this->currency,
            'onboarded_at' => $this->onboarded_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'stores_count' => $this->whenCounted('stores'),
            'users_count' => $this->whenCounted('users'),
            'subscription' => new SubscriptionResource($this->whenLoaded('activeSubscription')),
            'stores' => StoreResource::collection($this->whenLoaded('stores')),
            'users' => UserResource::collection($this->whenLoaded('users')),
        ];
    }
}
