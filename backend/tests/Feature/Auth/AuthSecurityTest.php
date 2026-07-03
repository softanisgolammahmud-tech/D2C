<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Domain\Security\Models\ActivityLog;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_login_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/merchant/auth/login', [
                'email' => 'unknown@test.local',
                'password' => 'wrong-password',
            ])->assertStatus(422);
        }

        $this->postJson('/api/v1/merchant/auth/login', [
            'email' => 'unknown@test.local',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_merchant_login_is_audited_for_success_and_failure(): void
    {
        $user = User::query()->create([
            'name' => 'Merchant User',
            'email' => 'merchant-user@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);

        $this->postJson('/api/v1/merchant/auth/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertStatus(422);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'merchant.auth.login.failed',
            'actor_id' => null,
        ]);

        $this->postJson('/api/v1/merchant/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'merchant.auth.login',
            'actor_id' => $user->id,
        ]);

        /** @var ActivityLog $latestLogin */
        $latestLogin = ActivityLog::query()
            ->where('action', 'merchant.auth.login')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('merchant', $latestLogin->actor_type);
    }
}
