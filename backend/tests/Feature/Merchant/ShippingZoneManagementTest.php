<?php

declare(strict_types=1);

namespace Tests\Feature\Merchant;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Shipping\Models\ShippingZone;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShippingZoneManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_can_manage_shipping_zones(): void
    {
        $merchantA = Merchant::query()->create(['name' => 'A', 'slug' => 'ship-a', 'status' => 'active']);
        $merchantB = Merchant::query()->create(['name' => 'B', 'slug' => 'ship-b', 'status' => 'active']);

        $userA = User::query()->create([
            'name' => 'A', 'email' => 'shipa@test.local',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $userA->merchants()->attach($merchantA->id, ['is_owner' => true, 'role' => 'merchant_owner']);

        Sanctum::actingAs($userA);

        $create = $this->postJson('/api/v1/merchant/shipping/zones', [
            'name' => 'Dhaka Metro',
            'districts' => ['Dhaka'],
            'fee_minor' => 6000,
            'is_default' => true,
        ], ['X-Merchant-Id' => $merchantA->id]);

        $create->assertCreated()->assertJsonPath('data.fee_minor', 6000);

        $zoneB = ShippingZone::query()->create([
            'merchant_id' => $merchantB->id,
            'name' => 'Secret',
            'districts' => [],
            'fee_minor' => 1000,
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->getJson("/api/v1/merchant/shipping/zones/{$zoneB->id}", ['X-Merchant-Id' => $merchantA->id])
            ->assertNotFound();
    }
}
