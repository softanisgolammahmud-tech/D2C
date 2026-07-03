<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Actions;

use App\Domain\Funnel\Models\FunnelPage;
use App\Enums\PageStatus;

class UpdateFunnelPageAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(FunnelPage $page, array $data): FunnelPage
    {
        $page->fill([
            'name' => $data['name'] ?? $page->name,
            'slug' => $data['slug'] ?? $page->slug,
        ]);

        if (array_key_exists('schema', $data)) {
            $page->draft_schema = $data['schema'];
        }

        if (($data['status'] ?? null) === PageStatus::Archived->value) {
            $page->status = PageStatus::Archived;
        }

        $page->save();

        return $page->refresh()->load(['store', 'publishedVersion']);
    }
}
