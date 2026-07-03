<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Merchant\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Merchant */
class MerchantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'status' => $this->status?->value,
            'currency' => $this->currency,
            'locale' => $this->locale,
            'stores' => StoreResource::collection($this->whenLoaded('stores')),
        ];
    }
}
