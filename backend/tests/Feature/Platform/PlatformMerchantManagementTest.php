<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Platform\Models\Plan;
use App\Enums\StoreStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformMerchantManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $platformUser;

    private Plan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->platformUser = User::query()->create([
            'name' => 'Platform Owner',
            'email' => 'platform-owner@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Platform,
        ]);

        $this->plan = Plan::query()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price_minor' => 0,
            'is_active' => true,
        ]);
    }

    /** @return array{merchant: Merchant, ownerEmail: string} */
    private function createMerchantViaApi(): array
    {
        Sanctum::actingAs($this->platformUser);

        $response = $this->postJson('/api/v1/platform/merchants', [
            'name' => 'Acme Traders',
            'owner_name' => 'Acme Owner',
            'owner_email' => 'owner@acme.local',
            'owner_password' => 'secret-password',
            'plan_id' => $this->plan->id,
            'domain' => 'acme.localhost',
        ]);

        $response->assertCreated();

        $merchant = Merchant::query()->findOrFail((int) $response->json('data.id'));

        return ['merchant' => $merchant, 'ownerEmail' => 'owner@acme.local'];
    }

    public function test_create_merchant_provisions_owner_store_and_subscription(): void
    {
        ['merchant' => $merchant] = $this->createMerchantViaApi();

        $this->assertSame('active', $merchant->status->value);
        $this->assertSame('acme-traders', $merchant->slug);

        $owner = User::query()->where('email', 'owner@acme.local')->firstOrFail();
        $this->assertSame(UserType::Merchant, $owner->user_type);
        $this->assertTrue(
            $owner->merchants()->where('merchants.id', $merchant->id)->wherePivot('is_owner', true)->exists()
        );

        $this->assertDatabaseHas('subscriptions', [
            'merchant_id' => $merchant->id,
            'plan_id' => $this->plan->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('stores', [
            'merchant_id' => $merchant->id,
            'status' => StoreStatus::Active->value,
        ]);

        $this->assertDatabaseHas('store_domains', [
            'domain' => 'acme.localhost',
            'is_verified' => true,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.merchant.create',
            'actor_id' => $this->platformUser->id,
            'merchant_id' => $merchant->id,
        ]);

        // The provisioned owner can log in to the merchant API.
        $this->postJson('/api/v1/merchant/auth/login', [
            'email' => 'owner@acme.local',
            'password' => 'secret-password',
        ])->assertOk();
    }

    public function test_merchant_list_supports_search_and_status_filter(): void
    {
        $this->createMerchantViaApi();

        Merchant::query()->create([
            'name' => 'Other Shop',
            'slug' => 'other-shop',
            'status' => 'suspended',
        ]);

        $this->getJson('/api/v1/platform/merchants?search=acme')
            ->assertOk()
            ->assertJsonCount(1, 'data.merchants')
            ->assertJsonPath('data.merchants.0.slug', 'acme-traders');

        $this->getJson('/api/v1/platform/merchants?status=suspended')
            ->assertOk()
            ->assertJsonCount(1, 'data.merchants')
            ->assertJsonPath('data.merchants.0.slug', 'other-shop');
    }

    public function test_merchant_detail_includes_stores_subscription_and_usage(): void
    {
        ['merchant' => $merchant] = $this->createMerchantViaApi();

        $this->getJson("/api/v1/platform/merchants/{$merchant->id}")
            ->assertOk()
            ->assertJsonPath('data.merchant.id', $merchant->id)
            ->assertJsonPath('data.merchant.subscription.plan.slug', 'starter')
            ->assertJsonCount(1, 'data.merchant.stores')
            ->assertJsonPath('data.usage.products', 0)
            ->assertJsonPath('data.usage.orders', 0);
    }

    public function test_suspend_blocks_login_merchant_api_and_storefront(): void
    {
        ['merchant' => $merchant, 'ownerEmail' => $ownerEmail] = $this->createMerchantViaApi();

        $this->patchJson("/api/v1/platform/merchants/{$merchant->id}/suspend")
            ->assertOk()
            ->assertJsonPath('data.status', 'suspended');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.merchant.suspend',
            'actor_id' => $this->platformUser->id,
            'merchant_id' => $merchant->id,
        ]);

        // Suspended merchant's owner cannot log in.
        $this->postJson('/api/v1/merchant/auth/login', [
            'email' => $ownerEmail,
            'password' => 'secret-password',
        ])->assertForbidden();

        // Existing tokens are blocked by the merchant context middleware.
        $owner = User::query()->where('email', $ownerEmail)->firstOrFail();
        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/merchant/products', [
            'X-Merchant-Id' => $merchant->id,
        ])->assertForbidden();

        // Storefront resolution returns 410 for the suspended merchant.
        $this->getJson('http://acme.localhost/api/v1/store/products')->assertGone();

        // Reactivation restores access.
        Sanctum::actingAs($this->platformUser);
        $this->patchJson("/api/v1/platform/merchants/{$merchant->id}/activate")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $this->postJson('/api/v1/merchant/auth/login', [
            'email' => $ownerEmail,
            'password' => 'secret-password',
        ])->assertOk();

        $this->getJson('http://acme.localhost/api/v1/store/products')->assertOk();
    }

    public function test_create_merchant_validates_owner_email_and_plan(): void
    {
        Sanctum::actingAs($this->platformUser);

        $this->postJson('/api/v1/platform/merchants', [
            'name' => 'Broken',
            'owner_name' => 'Broken Owner',
            'owner_email' => 'not-an-email',
            'owner_password' => 'short',
            'plan_id' => 999,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['owner_email', 'owner_password', 'plan_id']);
    }
}
