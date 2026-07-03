<?php

declare(strict_types=1);

namespace Tests\Feature\Catalog;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUserA;

    private Merchant $merchantA;

    private User $merchantUserB;

    private Merchant $merchantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchantA = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'status' => 'active',
        ]);

        $this->merchantB = Merchant::query()->create([
            'name' => 'Merchant B',
            'slug' => 'merchant-b',
            'status' => 'active',
        ]);

        $this->merchantUserA = User::query()->create([
            'name' => 'User A',
            'email' => 'usera@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);
        $this->merchantUserA->merchants()->attach($this->merchantA->id, ['is_owner' => true]);

        $this->merchantUserB = User::query()->create([
            'name' => 'User B',
            'email' => 'userb@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);
        $this->merchantUserB->merchants()->attach($this->merchantB->id, ['is_owner' => true]);
    }

    public function test_merchant_can_create_and_list_own_products(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $response = $this->postJson('/api/v1/merchant/products', [
            'title' => 'Test Product',
            'price_minor' => 10000,
            'status' => ProductStatus::Active->value,
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.title', 'Test Product');

        $listResponse = $this->getJson('/api/v1/merchant/products', [
            'X-Merchant-Id' => $this->merchantA->id,
        ]);

        $listResponse->assertOk()
            ->assertJsonCount(1, 'data.products');
    }

    public function test_merchant_cannot_view_other_merchant_product(): void
    {
        $product = Product::query()->create([
            'merchant_id' => $this->merchantB->id,
            'title' => 'Secret Product',
            'slug' => 'secret-product',
            'status' => ProductStatus::Active,
            'price_minor' => 5000,
        ]);

        Sanctum::actingAs($this->merchantUserA);

        $this->getJson("/api/v1/merchant/products/{$product->id}", [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertNotFound();
    }

    public function test_merchant_cannot_update_other_merchant_product(): void
    {
        $product = Product::query()->create([
            'merchant_id' => $this->merchantB->id,
            'title' => 'Other Product',
            'slug' => 'other-product',
            'status' => ProductStatus::Active,
            'price_minor' => 5000,
        ]);

        Sanctum::actingAs($this->merchantUserA);

        $this->putJson("/api/v1/merchant/products/{$product->id}", [
            'title' => 'Hacked',
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertNotFound();
    }

    public function test_merchant_can_create_category(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $response = $this->postJson('/api/v1/merchant/categories', [
            'name' => 'Skincare',
            'slug' => 'skincare',
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Skincare');

        $this->assertDatabaseHas('categories', [
            'merchant_id' => $this->merchantA->id,
            'slug' => 'skincare',
        ]);
    }

    public function test_merchant_can_update_category(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $category = Category::query()->create([
            'merchant_id' => $this->merchantA->id,
            'name' => 'Old Name',
            'slug' => 'old-name',
        ]);

        $this->putJson("/api/v1/merchant/categories/{$category->id}", [
            'name' => 'New Name',
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonPath('data.name', 'New Name');
    }

    public function test_merchant_can_adjust_variant_stock(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $product = Product::query()->create([
            'merchant_id' => $this->merchantA->id,
            'title' => 'Stock Product',
            'slug' => 'stock-product',
            'status' => ProductStatus::Active,
            'price_minor' => 10000,
        ]);

        $variant = $product->variants()->create([
            'title' => 'Default',
            'price_minor' => 10000,
            'stock_qty' => 5,
            'is_default' => true,
        ]);

        $this->patchJson(
            "/api/v1/merchant/products/{$product->id}/variants/{$variant->id}/stock",
            ['stock_qty' => 99],
            ['X-Merchant-Id' => $this->merchantA->id],
        )->assertOk()
            ->assertJsonPath('data.stock_qty', 99);
    }

    public function test_storefront_lists_active_products_for_store_merchant(): void
    {
        Product::query()->create([
            'merchant_id' => $this->merchantA->id,
            'title' => 'Active Product',
            'slug' => 'active-product',
            'status' => ProductStatus::Active,
            'price_minor' => 10000,
        ]);

        Product::query()->create([
            'merchant_id' => $this->merchantA->id,
            'title' => 'Draft Product',
            'slug' => 'draft-product',
            'status' => ProductStatus::Draft,
            'price_minor' => 10000,
        ]);

        $store = Store::query()->create([
            'merchant_id' => $this->merchantA->id,
            'name' => 'Store A',
            'slug' => 'store-a',
            'status' => StoreStatus::Active,
        ]);

        $store->domains()->create([
            'domain' => 'store-a.test',
            'is_primary' => true,
            'is_verified' => true,
        ]);

        $response = $this->getJson('http://store-a.test/api/v1/store/products');

        $response->assertOk()
            ->assertJsonCount(1, 'data.products')
            ->assertJsonPath('data.products.0.slug', 'active-product');
    }
}
