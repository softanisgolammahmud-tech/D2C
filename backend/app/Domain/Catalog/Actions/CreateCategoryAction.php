<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Category;
use Illuminate\Support\Str;

class CreateCategoryAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $merchantId, array $data): Category
    {
        return Category::query()->create([
            'merchant_id' => $merchantId,
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'name_bn' => $data['name_bn'] ?? null,
            'slug' => $data['slug'] ?? Str::slug($data['name']),
            'sort_order' => $data['sort_order'] ?? 0,
        ]);
    }
}
