<?php

declare(strict_types=1);

namespace Tests\Feature\Merchant;

use App\Domain\Coupon\Models\Coupon;
use App\Domain\Merchant\Models\Merchant;
use App\Enums\CouponType;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CouponManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $userA;

    private Merchant $merchantA;

    private User $userB;

    private Merchant $merchantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchantA = Merchant::query()->create(['name' => 'A', 'slug' => 'merchant-a', 'status' => 'active']);
        $this->merchantB = Merchant::query()->create(['name' => 'B', 'slug' => 'merchant-b', 'status' => 'active']);

        $this->userA = User::query()->create([
            'name' => 'User A', 'email' => 'a@test.local',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $this->userA->merchants()->attach($this->merchantA->id, ['is_owner' => true, 'role' => 'merchant_owner']);

        $this->userB = User::query()->create([
            'name' => 'User B', 'email' => 'b@test.local',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $this->userB->merchants()->attach($this->merchantB->id, ['is_owner' => true, 'role' => 'merchant_owner']);
    }

    public function test_merchant_can_crud_coupons(): void
    {
        Sanctum::actingAs($this->userA);

        $create = $this->postJson('/api/v1/merchant/coupons', [
            'code' => 'save10',
            'type' => CouponType::Percent->value,
            'value' => 10,
            'min_order_minor' => 1000,
            'is_active' => true,
        ], ['X-Merchant-Id' => $this->merchantA->id]);

        $create->assertCreated()->assertJsonPath('data.code', 'SAVE10');
        $couponId = $create->json('data.id');

        $this->assertDatabaseHas('activity_logs', ['action' => 'merchant.coupon.create']);

        $this->putJson("/api/v1/merchant/coupons/{$couponId}", [
            'value' => 15,
        ], ['X-Merchant-Id' => $this->merchantA->id])
            ->assertOk()
            ->assertJsonPath('data.value', 15);

        $this->deleteJson("/api/v1/merchant/coupons/{$couponId}", [], ['X-Merchant-Id' => $this->merchantA->id])
            ->assertOk();

        $this->assertDatabaseMissing('coupons', ['id' => $couponId]);
    }

    public function test_merchant_cannot_access_other_merchant_coupon(): void
    {
        $coupon = Coupon::query()->create([
            'merchant_id' => $this->merchantB->id,
            'code' => 'SECRET',
            'type' => CouponType::Fixed,
            'value' => 500,
            'min_order_minor' => 0,
            'is_active' => true,
        ]);

        Sanctum::actingAs($this->userA);

        $this->getJson("/api/v1/merchant/coupons/{$coupon->id}", ['X-Merchant-Id' => $this->merchantA->id])
            ->assertNotFound();
    }
}
