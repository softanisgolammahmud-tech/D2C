<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Integration\Models\MerchantIntegration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin MerchantIntegration */
class PixelIntegrationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $pixelId = $this->config['pixel_id'] ?? null;
        $hasToken = ! empty($this->config['access_token']);

        return [
            'id' => $this->id,
            'pixel_id' => $pixelId,
            'has_access_token' => $hasToken,
            'is_enabled' => $this->is_enabled,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
