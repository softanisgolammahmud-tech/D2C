<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Funnel\Models\FunnelPage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FunnelPage */
class FunnelPageResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'store_id' => $this->store_id,
            'name' => $this->name,
            'slug' => $this->slug,
            'template_key' => $this->template_key,
            'page_type' => $this->page_type,
            'status' => $this->status->value,
            'draft_schema' => $this->draft_schema,
            'published_version' => new PageVersionResource($this->whenLoaded('publishedVersion')),
            'published_at' => $this->published_at?->toIso8601String(),
            'store' => new StoreResource($this->whenLoaded('store')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
