<?php

declare(strict_types=1);

namespace App\Domain\Funnel\Repositories;

use App\Domain\Funnel\Models\PageTemplate;
use Illuminate\Database\Eloquent\Collection;

class PageTemplateRepository
{
    /**
     * @return Collection<int, PageTemplate>
     */
    public function allActive(): Collection
    {
        return PageTemplate::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    public function findActiveByKey(string $key): PageTemplate
    {
        return PageTemplate::query()
            ->where('is_active', true)
            ->where('key', $key)
            ->firstOrFail();
    }
}
