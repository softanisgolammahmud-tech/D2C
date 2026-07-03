<?php

declare(strict_types=1);

namespace Tests\Feature\Merchant;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Team\Models\TeamInvite;
use App\Enums\MerchantTeamRole;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeamManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_can_invite_and_accept_team_member(): void
    {
        Notification::fake();

        $merchant = Merchant::query()->create(['name' => 'A', 'slug' => 'team-a', 'status' => 'active']);
        $owner = User::query()->create([
            'name' => 'Owner', 'email' => 'owner@team.test',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $owner->merchants()->attach($merchant->id, ['is_owner' => true, 'role' => 'merchant_owner']);

        Sanctum::actingAs($owner);

        $inviteResponse = $this->postJson('/api/v1/merchant/team', [
            'email' => 'staff@team.test',
            'role' => MerchantTeamRole::Staff->value,
        ], ['X-Merchant-Id' => $merchant->id]);

        $inviteResponse->assertCreated();
        $token = TeamInvite::query()->value('token');

        $this->postJson('/api/v1/merchant/team/accept', [
            'token' => $token,
            'name' => 'Staff User',
            'password' => 'password123',
        ])->assertOk();

        $this->assertDatabaseHas('merchant_user', [
            'merchant_id' => $merchant->id,
            'role' => MerchantTeamRole::Staff->value,
        ]);
    }

    public function test_cannot_remove_last_owner(): void
    {
        $merchant = Merchant::query()->create(['name' => 'A', 'slug' => 'team-b', 'status' => 'active']);
        $owner = User::query()->create([
            'name' => 'Owner', 'email' => 'solo@team.test',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $owner->merchants()->attach($merchant->id, ['is_owner' => true, 'role' => 'merchant_owner']);

        Sanctum::actingAs($owner);

        $this->deleteJson("/api/v1/merchant/team/members/{$owner->id}", [], ['X-Merchant-Id' => $merchant->id])
            ->assertStatus(422);
    }
}
