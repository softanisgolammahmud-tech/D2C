<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Domain\Catalog\Models\Product;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreCodOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_cod_order_endpoint_is_rate_limited(): void
    {
        $merchant = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'email' => 'a@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::query()->create([
            'merchant_id' => $merchant->id,
            'name' => 'Store A',
            'slug' => 'store-a',
            'status' => StoreStatus::Active,
        ]);

        $store->domains()->create([
            'domain' => 'store-a.test',
            'is_primary' => true,
            'is_verified' => true,
        ]);

        $product = Product::query()->create([
            'merchant_id' => $merchant->id,
            'title' => 'Hair Oil',
            'slug' => 'hair-oil',
            'status' => ProductStatus::Active,
            'price_minor' => 49900,
        ]);

        $variant = $product->variants()->create([
            'title' => '100ml',
            'price_minor' => 49900,
            'stock_qty' => 20,
            'is_default' => true,
        ]);

        for ($i = 0; $i < 20; $i++) {
            $this->postJson('http://store-a.test/api/v1/store/orders/cod', [
                'customer' => [
                    'name' => 'Rahim',
                    'phone' => "017100000{$i}",
                    'address_line' => 'House 1, Dhaka',
                ],
                'items' => [
                    [
                        'product_id' => $product->id,
                        'variant_id' => $variant->id,
                        'quantity' => 1,
                    ],
                ],
            ])->assertCreated();
        }

        $this->postJson('http://store-a.test/api/v1/store/orders/cod', [
            'customer' => [
                'name' => 'Rahim',
                'phone' => '01710000099',
                'address_line' => 'House 1, Dhaka',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 1,
                ],
            ],
        ])->assertTooManyRequests();
    }

    public function test_storefront_can_place_cod_order(): void
    {
        $merchant = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'email' => 'a@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::query()->create([
            'merchant_id' => $merchant->id,
            'name' => 'Store A',
            'slug' => 'store-a',
            'status' => StoreStatus::Active,
        ]);

        $store->domains()->create([
            'domain' => 'store-a.test',
            'is_primary' => true,
            'is_verified' => true,
        ]);

        $product = Product::query()->create([
            'merchant_id' => $merchant->id,
            'title' => 'Hair Oil',
            'slug' => 'hair-oil',
            'status' => ProductStatus::Active,
            'price_minor' => 49900,
        ]);

        $variant = $product->variants()->create([
            'title' => '100ml',
            'price_minor' => 49900,
            'stock_qty' => 20,
            'is_default' => true,
        ]);

        $response = $this->postJson('http://store-a.test/api/v1/store/orders/cod', [
            'customer' => [
                'name' => 'Rahim',
                'phone' => '01710000000',
                'address_line' => 'House 1, Dhaka',
                'city' => 'Dhaka',
            ],
            'items' => [
                [
                    'product_id' => $product->id,
                    'variant_id' => $variant->id,
                    'quantity' => 2,
                ],
            ],
            'shipping_minor' => 6000,
            'attribution_snapshot' => [
                'utm_source' => 'facebook',
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_method', 'cod')
            ->assertJsonPath('data.subtotal_minor', 99800)
            ->assertJsonPath('data.total_minor', 105800)
            ->assertJsonPath('data.items.0.quantity', 2);
    }

    public function test_storefront_cannot_place_order_with_other_merchant_product(): void
    {
        $merchantA = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'email' => 'a@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $merchantB = Merchant::query()->create([
            'name' => 'Merchant B',
            'slug' => 'merchant-b',
            'email' => 'b@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::query()->create([
            'merchant_id' => $merchantA->id,
            'name' => 'Store A',
            'slug' => 'store-a',
            'status' => StoreStatus::Active,
        ]);

        $store->domains()->create([
            'domain' => 'store-a.test',
            'is_primary' => true,
            'is_verified' => true,
        ]);

        $foreignProduct = Product::query()->create([
            'merchant_id' => $merchantB->id,
            'title' => 'Foreign Product',
            'slug' => 'foreign-product',
            'status' => ProductStatus::Active,
            'price_minor' => 10000,
        ]);

        $this->postJson('http://store-a.test/api/v1/store/orders/cod', [
            'customer' => [
                'name' => 'Karim',
                'phone' => '01710000001',
                'address_line' => 'House 2, Dhaka',
            ],
            'items' => [
                ['product_id' => $foreignProduct->id, 'quantity' => 1],
            ],
        ])->assertStatus(422);
    }
}
