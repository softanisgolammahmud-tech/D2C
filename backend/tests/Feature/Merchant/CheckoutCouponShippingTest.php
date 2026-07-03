<?php

declare(strict_types=1);

namespace Tests\Feature\Merchant;

use App\Domain\Catalog\Models\Product;
use App\Domain\Coupon\Models\Coupon;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Shipping\Models\ShippingZone;
use App\Enums\CouponType;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckoutCouponShippingTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_applies_coupon_and_shipping_zone(): void
    {
        $merchant = Merchant::query()->create([
            'name' => 'Merchant', 'slug' => 'm', 'status' => MerchantStatus::Active,
        ]);

        $store = Store::query()->create([
            'merchant_id' => $merchant->id, 'name' => 'Store', 'slug' => 'store', 'status' => StoreStatus::Active,
        ]);
        $store->domains()->create(['domain' => 'store.test', 'is_primary' => true, 'is_verified' => true]);

        ShippingZone::query()->create([
            'merchant_id' => $merchant->id,
            'name' => 'Dhaka',
            'districts' => ['Dhaka'],
            'fee_minor' => 6000,
            'is_default' => false,
            'is_active' => true,
        ]);

        Coupon::query()->create([
            'merchant_id' => $merchant->id,
            'code' => 'SAVE10',
            'type' => CouponType::Percent,
            'value' => 10,
            'min_order_minor' => 0,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'merchant_id' => $merchant->id,
            'title' => 'Oil',
            'slug' => 'oil',
            'status' => ProductStatus::Active,
            'price_minor' => 100000,
        ]);
        $product->variants()->create([
            'title' => 'Default', 'price_minor' => 100000, 'stock_qty' => 10, 'is_default' => true,
        ]);

        $response = $this->postJson('http://store.test/api/v1/store/checkout', [
            'customer' => [
                'name' => 'Karim', 'phone' => '01710000000', 'address_line' => 'Addr', 'city' => 'Dhaka',
            ],
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'coupon_code' => 'SAVE10',
            'payment' => ['method' => 'cod'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.order.subtotal_minor', 100000)
            ->assertJsonPath('data.order.shipping_minor', 6000)
            ->assertJsonPath('data.order.discount_minor', 10000)
            ->assertJsonPath('data.order.total_minor', 96000);
    }

    public function test_checkout_rejects_wrong_client_shipping_when_zones_configured(): void
    {
        $merchant = Merchant::query()->create([
            'name' => 'Merchant', 'slug' => 'm2', 'status' => MerchantStatus::Active,
        ]);

        $store = Store::query()->create([
            'merchant_id' => $merchant->id, 'name' => 'Store', 'slug' => 'store2', 'status' => StoreStatus::Active,
        ]);
        $store->domains()->create(['domain' => 'store2.test', 'is_primary' => true, 'is_verified' => true]);

        ShippingZone::query()->create([
            'merchant_id' => $merchant->id,
            'name' => 'Default',
            'districts' => [],
            'fee_minor' => 5000,
            'is_default' => true,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'merchant_id' => $merchant->id,
            'title' => 'Item',
            'slug' => 'item',
            'status' => ProductStatus::Active,
            'price_minor' => 10000,
        ]);
        $product->variants()->create([
            'title' => 'Default', 'price_minor' => 10000, 'stock_qty' => 10, 'is_default' => true,
        ]);

        $this->postJson('http://store2.test/api/v1/store/checkout', [
            'customer' => [
                'name' => 'Karim', 'phone' => '01710000001', 'address_line' => 'Addr',
            ],
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
            'shipping_minor' => 999,
            'payment' => ['method' => 'cod'],
        ])->assertStatus(422);
    }
}
