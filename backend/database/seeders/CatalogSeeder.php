<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Actions\CreateProductAction;
use App\Domain\Catalog\Models\Category;
use App\Domain\Merchant\Models\Merchant;
use App\Enums\ProductStatus;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::query()->where('slug', 'demo-merchant')->first();

        if ($merchant === null) {
            return;
        }

        $category = Category::query()->firstOrCreate(
            ['merchant_id' => $merchant->id, 'slug' => 'beauty'],
            ['name' => 'Beauty', 'name_bn' => 'সৌন্দর্য', 'sort_order' => 1],
        );

        $gadgetCategory = Category::query()->firstOrCreate(
            ['merchant_id' => $merchant->id, 'slug' => 'gadgets'],
            ['name' => 'Gadgets', 'name_bn' => 'গ্যাজেট', 'sort_order' => 2],
        );

        $action = app(CreateProductAction::class);

        $action->execute($merchant->id, [
            'title' => 'Herbal Hair Oil',
            'title_bn' => 'হারবাল হেয়ার অয়েল',
            'slug' => 'herbal-hair-oil',
            'description' => 'Natural hair oil to reduce hair fall in 30 days.',
            'description_bn' => '৩০ দিনে চুল পড়া কমাতে প্রাকৃতিক হেয়ার অয়েল।',
            'status' => ProductStatus::Active,
            'price_minor' => 49900,
            'compare_at_price_minor' => 79900,
            'sku' => 'HAIR-OIL-001',
            'category_ids' => [$category->id],
            'variants' => [
                [
                    'title' => '100ml',
                    'sku' => 'HAIR-OIL-100',
                    'price_minor' => 49900,
                    'compare_at_price_minor' => 79900,
                    'stock_qty' => 150,
                    'is_default' => true,
                ],
                [
                    'title' => '200ml',
                    'sku' => 'HAIR-OIL-200',
                    'price_minor' => 89900,
                    'compare_at_price_minor' => 129900,
                    'stock_qty' => 80,
                ],
            ],
            'images' => [
                [
                    'path' => '/storage/demo/hair-oil-1.jpg',
                    'alt_text' => 'Herbal Hair Oil bottle',
                    'is_primary' => true,
                ],
            ],
        ]);

        $action->execute($merchant->id, [
            'title' => 'Kitchen Chopper Pro',
            'title_bn' => 'কিচেন চপার প্রো',
            'slug' => 'kitchen-chopper-pro',
            'description' => '5-minute vegetable chopping solution.',
            'status' => ProductStatus::Active,
            'price_minor' => 129900,
            'compare_at_price_minor' => 199900,
            'sku' => 'CHOPPER-001',
            'category_ids' => [$gadgetCategory->id],
            'variants' => [
                [
                    'title' => 'Standard',
                    'price_minor' => 129900,
                    'stock_qty' => 200,
                    'is_default' => true,
                ],
            ],
            'images' => [
                ['path' => '/storage/demo/chopper-1.jpg', 'is_primary' => true],
            ],
        ]);
    }
}
