<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Product;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Actions\CreateCodOrderAction;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $merchant = Merchant::query()->where('slug', 'demo-merchant')->first();
        $store = Store::query()->where('merchant_id', $merchant?->id)->where('slug', 'demo-store')->first();
        $product = Product::query()
            ->where('merchant_id', $merchant?->id)
            ->where('slug', 'herbal-hair-oil')
            ->first();

        if ($merchant === null || $store === null || $product === null) {
            return;
        }

        $variant = $product->defaultVariant();
        if ($variant === null) {
            return;
        }

        app(CreateCodOrderAction::class)->execute($store, [
            'customer' => [
                'name' => 'Rahim Uddin',
                'phone' => '01711112222',
                'address_line' => 'House 12, Road 5, Dhanmondi',
                'area' => 'Dhanmondi',
                'city' => 'Dhaka',
                'country' => 'BD',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                ],
            ],
            'shipping_minor' => 6000,
            'attribution_snapshot' => [
                'utm_source' => 'facebook',
                'utm_campaign' => 'hair-oil-launch',
            ],
        ]);
    }
}
