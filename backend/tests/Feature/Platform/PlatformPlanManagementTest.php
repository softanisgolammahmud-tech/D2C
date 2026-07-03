<?php

declare(strict_types=1);

namespace Tests\Feature\Platform;

use App\Domain\Platform\Models\Plan;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PlatformPlanManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $platformUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->platformUser = User::query()->create([
            'name' => 'Platform Owner',
            'email' => 'platform-owner@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Platform,
        ]);

        Sanctum::actingAs($this->platformUser);
    }

    public function test_platform_user_can_create_and_list_plans(): void
    {
        $this->postJson('/api/v1/platform/plans', [
            'name' => 'Growth',
            'slug' => 'growth',
            'price_minor' => 150000,
            'interval' => 'monthly',
            'features' => ['stores' => 3, 'templates' => 20],
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'growth')
            ->assertJsonPath('data.price_minor', 150000);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.plan.create',
            'actor_id' => $this->platformUser->id,
        ]);

        $this->getJson('/api/v1/platform/plans')
            ->assertOk()
            ->assertJsonCount(1, 'data.plans');
    }

    public function test_platform_user_can_update_plan(): void
    {
        $plan = Plan::query()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price_minor' => 0,
        ]);

        $this->patchJson("/api/v1/platform/plans/{$plan->id}", [
            'price_minor' => 99900,
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('data.price_minor', 99900)
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.plan.update',
            'actor_id' => $this->platformUser->id,
            'subject_id' => $plan->id,
        ]);
    }

    public function test_plan_validation_rejects_duplicate_slug_and_negative_price(): void
    {
        Plan::query()->create([
            'name' => 'Starter',
            'slug' => 'starter',
            'price_minor' => 0,
        ]);

        $this->postJson('/api/v1/platform/plans', [
            'name' => 'Starter Clone',
            'slug' => 'starter',
            'price_minor' => -5,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['slug', 'price_minor']);
    }
}
