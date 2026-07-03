<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Product;
use App\Domain\Funnel\Actions\CreateFunnelPageAction;
use App\Domain\Funnel\Actions\PublishFunnelPageAction;
use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use Illuminate\Database\Seeder;

class FunnelSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::query()->where('slug', 'demo-merchant')->first();

        if ($merchant === null) {
            return;
        }

        $store = Store::query()->where('merchant_id', $merchant->id)->first();
        $product = Product::query()
            ->where('merchant_id', $merchant->id)
            ->where('slug', 'herbal-hair-oil')
            ->first();

        if ($store === null || $product === null) {
            return;
        }

        if (FunnelPage::query()->where('store_id', $store->id)->where('slug', 'hair-oil-offer')->exists()) {
            return;
        }

        $page = app(CreateFunnelPageAction::class)->execute($merchant->id, $store->id, [
            'name' => 'Hair Oil Offer',
            'slug' => 'hair-oil-offer',
            'template_key' => 'lp_cod_01',
        ]);

        // Bind the demo product to every section that supports product binding.
        $schema = $page->draft_schema;
        foreach ($schema['sections'] as $index => $section) {
            if (in_array($section['type'], ['hero_single_product', 'pricing_offer', 'cod_order_form'], true)) {
                $schema['sections'][$index]['props']['productBinding'] = [
                    'productId' => $product->id,
                    'variantMode' => 'single',
                ];
            }
        }
        $page->update(['draft_schema' => $schema]);

        app(PublishFunnelPageAction::class)->execute($page->refresh());
    }
}
