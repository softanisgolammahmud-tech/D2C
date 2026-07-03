<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Category;

class UpdateCategoryAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Category $category, array $data): Category
    {
        $category->update([
            'name' => $data['name'] ?? $category->name,
            'name_bn' => $data['name_bn'] ?? $category->name_bn,
            'slug' => $data['slug'] ?? $category->slug,
            'parent_id' => array_key_exists('parent_id', $data) ? $data['parent_id'] : $category->parent_id,
            'sort_order' => $data['sort_order'] ?? $category->sort_order,
        ]);

        return $category->fresh();
    }
}
