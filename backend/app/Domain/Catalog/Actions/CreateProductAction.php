<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use App\Domain\Catalog\Models\ProductVariant;
use App\Enums\ProductStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateProductAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(int $merchantId, array $data): Product
    {
        return DB::transaction(function () use ($merchantId, $data): Product {
            $slug = $data['slug'] ?? Str::slug($data['title']);

            $product = Product::query()->create([
                'merchant_id' => $merchantId,
                'title' => $data['title'],
                'title_bn' => $data['title_bn'] ?? null,
                'slug' => $slug,
                'description' => $data['description'] ?? null,
                'description_bn' => $data['description_bn'] ?? null,
                'status' => $data['status'] ?? ProductStatus::Draft,
                'price_minor' => $data['price_minor'],
                'compare_at_price_minor' => $data['compare_at_price_minor'] ?? null,
                'sku' => $data['sku'] ?? null,
                'track_inventory' => $data['track_inventory'] ?? true,
            ]);

            $this->syncVariants($product, $data['variants'] ?? []);
            $this->syncImages($product, $data['images'] ?? []);
            $this->syncCategories($product, $data['category_ids'] ?? []);

            return $product->load(['variants', 'images', 'categories']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $variants
     */
    private function syncVariants(Product $product, array $variants): void
    {
        if ($variants === []) {
            ProductVariant::query()->create([
                'product_id' => $product->id,
                'title' => 'Default',
                'price_minor' => $product->price_minor,
                'compare_at_price_minor' => $product->compare_at_price_minor,
                'stock_qty' => 0,
                'is_default' => true,
                'sort_order' => 0,
            ]);

            return;
        }

        foreach ($variants as $index => $variant) {
            ProductVariant::query()->create([
                'product_id' => $product->id,
                'title' => $variant['title'],
                'sku' => $variant['sku'] ?? null,
                'price_minor' => $variant['price_minor'],
                'compare_at_price_minor' => $variant['compare_at_price_minor'] ?? null,
                'stock_qty' => $variant['stock_qty'] ?? 0,
                'options' => $variant['options'] ?? null,
                'is_default' => $variant['is_default'] ?? ($index === 0),
                'sort_order' => $variant['sort_order'] ?? $index,
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $images
     */
    private function syncImages(Product $product, array $images): void
    {
        foreach ($images as $index => $image) {
            ProductImage::query()->create([
                'product_id' => $product->id,
                'path' => $image['path'],
                'alt_text' => $image['alt_text'] ?? null,
                'sort_order' => $image['sort_order'] ?? $index,
                'is_primary' => $image['is_primary'] ?? ($index === 0),
            ]);
        }
    }

    /**
     * @param  array<int, int>  $categoryIds
     */
    private function syncCategories(Product $product, array $categoryIds): void
    {
        if ($categoryIds !== []) {
            $product->categories()->sync($categoryIds);
        }
    }
}
