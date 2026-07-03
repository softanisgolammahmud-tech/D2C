<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Funnel\Models\PageTemplate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PageTemplate */
class PageTemplateResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'category' => $this->category,
            'description' => $this->description,
            'schema' => $this->schema,
        ];
    }
}
