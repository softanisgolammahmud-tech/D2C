<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Domain\Security\Services\PlatformTwoFactorService;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class PlatformMfaTest extends TestCase
{
    use RefreshDatabase;

    public function test_platform_login_without_mfa_returns_sanctum_token(): void
    {
        $user = $this->createPlatformUser();

        $response = $this->postJson('/api/v1/platform/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token', fn ($token): bool => is_string($token) && $token !== '')
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonMissing(['data' => ['mfa_required' => true]]);
    }

    public function test_platform_login_with_mfa_returns_challenge_token(): void
    {
        $user = $this->enableMfaForUser($this->createPlatformUser());

        $response = $this->postJson('/api/v1/platform/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.mfa_required', true)
            ->assertJsonPath('data.mfa_token', fn ($token): bool => is_string($token) && $token !== '')
            ->assertJsonMissing(['data' => ['token' => true]]);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.auth.mfa.challenge',
            'actor_id' => $user->id,
        ]);
    }

    public function test_mfa_verify_returns_sanctum_token_for_valid_code(): void
    {
        $user = $this->enableMfaForUser($this->createPlatformUser());
        $secret = $this->decryptSecret($user);
        $code = (new Google2FA())->getCurrentOtp($secret);

        $login = $this->postJson('/api/v1/platform/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $response = $this->postJson('/api/v1/platform/auth/mfa/verify', [
            'mfa_token' => $login->json('data.mfa_token'),
            'code' => $code,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.token', fn ($token): bool => is_string($token) && $token !== '')
            ->assertJsonPath('data.user.email', $user->email);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.auth.login',
            'actor_id' => $user->id,
        ]);
    }

    public function test_mfa_verify_rejects_invalid_code(): void
    {
        $user = $this->enableMfaForUser($this->createPlatformUser());

        $login = $this->postJson('/api/v1/platform/auth/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertOk();

        $this->postJson('/api/v1/platform/auth/mfa/verify', [
            'mfa_token' => $login->json('data.mfa_token'),
            'code' => '000000',
        ])->assertStatus(422);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.auth.mfa.verify.failed',
            'actor_id' => $user->id,
        ]);
    }

    public function test_authenticated_user_can_enable_and_confirm_mfa(): void
    {
        $user = $this->createPlatformUser();
        Sanctum::actingAs($user);

        $enable = $this->postJson('/api/v1/platform/auth/mfa/enable')->assertOk();
        $secret = $enable->json('data.secret');
        $code = (new Google2FA())->getCurrentOtp($secret);

        $this->postJson('/api/v1/platform/auth/mfa/confirm', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.mfa_enabled', true);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.auth.mfa.enable',
            'actor_id' => $user->id,
        ]);
    }

    public function test_authenticated_user_can_disable_mfa_with_password_and_code(): void
    {
        $user = $this->enableMfaForUser($this->createPlatformUser());
        Sanctum::actingAs($user);

        $secret = $this->decryptSecret($user);
        $code = (new Google2FA())->getCurrentOtp($secret);

        $this->postJson('/api/v1/platform/auth/mfa/disable', [
            'password' => 'password',
            'code' => $code,
        ])->assertOk()
            ->assertJsonPath('data.mfa_enabled', false);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform.auth.mfa.disable',
            'actor_id' => $user->id,
        ]);
    }

    private function createPlatformUser(): User
    {
        return User::query()->create([
            'name' => 'Platform Admin',
            'email' => 'platform-mfa@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Platform,
        ]);
    }

    private function enableMfaForUser(User $user): User
    {
        $service = app(PlatformTwoFactorService::class);
        $secret = $service->generateSecret();
        $service->storePendingSecret($user, $secret);
        $user->refresh();

        $code = (new Google2FA())->getCurrentOtp($secret);
        $this->assertTrue($service->verifyCode($user, $code));
        $service->confirm($user);

        return $user->refresh();
    }

    private function decryptSecret(User $user): string
    {
        return Crypt::decryptString((string) $user->two_factor_secret);
    }
}
