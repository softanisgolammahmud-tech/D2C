<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductImage;
use App\Support\ProductMediaStorage;
use Illuminate\Http\UploadedFile;

class UploadProductImageAction
{
    public function execute(Product $product, UploadedFile $file, bool $isPrimary = false): ProductImage
    {
        $disk = ProductMediaStorage::disk();
        $storedPath = $file->store("merchants/{$product->merchant_id}/products/{$product->id}", $disk);

        if ($isPrimary) {
            $product->images()->update(['is_primary' => false]);
        }

        $sortOrder = (int) $product->images()->max('sort_order') + 1;

        return ProductImage::query()->create([
            'product_id' => $product->id,
            'path' => $storedPath,
            'alt_text' => $file->getClientOriginalName(),
            'sort_order' => $sortOrder,
            'is_primary' => $isPrimary || ! $product->images()->exists(),
        ]);
    }
}
