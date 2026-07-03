<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_platform_endpoints(): void
    {
        $this->getJson('/api/v1/platform/merchants')->assertUnauthorized();
        $this->getJson('/api/v1/platform/plans')->assertUnauthorized();
        $this->getJson('/api/v1/platform/templates')->assertUnauthorized();
    }

    public function test_merchant_user_cannot_access_platform_endpoints(): void
    {
        $merchantUser = User::query()->create([
            'name' => 'Merchant User',
            'email' => 'merchant-user@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);

        Sanctum::actingAs($merchantUser);

        $this->getJson('/api/v1/platform/merchants')->assertForbidden();
        $this->postJson('/api/v1/platform/plans', ['name' => 'X'])->assertForbidden();
        $this->getJson('/api/v1/platform/templates')->assertForbidden();
    }

    public function test_platform_user_can_access_platform_endpoints(): void
    {
        $platformUser = User::query()->create([
            'name' => 'Platform Owner',
            'email' => 'platform-owner@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Platform,
        ]);

        Sanctum::actingAs($platformUser);

        $this->getJson('/api/v1/platform/merchants')->assertOk();
        $this->getJson('/api/v1/platform/plans')->assertOk();
        $this->getJson('/api/v1/platform/templates')->assertOk();
    }
}
