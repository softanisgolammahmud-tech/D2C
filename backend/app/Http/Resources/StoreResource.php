<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Merchant\Models\Store;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Store */
class StoreResource extends JsonResource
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
            'status' => $this->status->value,
            'branding' => $this->branding,
            'domains' => $this->whenLoaded('domains', fn () => $this->domains->pluck('domain')),
        ];
    }
}
