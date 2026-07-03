<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Funnel\Models\PageTemplate;

class UpsertPageTemplateAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PageTemplate
    {
        return PageTemplate::query()->create($data)->refresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PageTemplate $template, array $data): PageTemplate
    {
        $template->fill($data)->save();

        return $template->refresh();
    }

    public function setActive(PageTemplate $template, bool $isActive): PageTemplate
    {
        $template->forceFill(['is_active' => $isActive])->save();

        return $template->refresh();
    }
}
