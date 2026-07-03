<?php

declare(strict_types=1);

namespace Tests\Feature\Merchant;

use App\Domain\Integration\Models\MerchantIntegration;
use App\Domain\Merchant\Models\Merchant;
use App\Enums\IntegrationType;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PixelIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_can_upsert_pixel_settings(): void
    {
        $merchant = Merchant::query()->create(['name' => 'A', 'slug' => 'pixel-a', 'status' => 'active']);
        $user = User::query()->create([
            'name' => 'Owner', 'email' => 'pixel@test.local',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $user->merchants()->attach($merchant->id, ['is_owner' => true, 'role' => 'merchant_owner']);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/merchant/integrations/pixel', [
            'pixel_id' => '123456789',
            'access_token' => 'secret-token',
            'is_enabled' => true,
        ], ['X-Merchant-Id' => $merchant->id])
            ->assertCreated()
            ->assertJsonPath('data.pixel_id', '123456789')
            ->assertJsonPath('data.has_access_token', true);

        $integration = MerchantIntegration::query()->first();
        $this->assertNotSame('secret-token', $integration?->config['access_token']);
    }

    public function test_bootstrap_exposes_pixel_id_not_token(): void
    {
        $merchant = Merchant::query()->create(['name' => 'A', 'slug' => 'pixel-b', 'status' => 'active']);
        $store = $merchant->stores()->create(['name' => 'S', 'slug' => 's', 'status' => 'active']);
        $store->domains()->create(['domain' => 'pixel-store.test', 'is_primary' => true, 'is_verified' => true]);

        MerchantIntegration::query()->create([
            'merchant_id' => $merchant->id,
            'type' => IntegrationType::Pixel,
            'config' => ['pixel_id' => '999888777', 'access_token' => Crypt::encryptString('hidden')],
            'is_enabled' => true,
        ]);

        $this->getJson('http://pixel-store.test/api/v1/store/bootstrap')
            ->assertOk()
            ->assertJsonPath('data.pixel.pixel_id', '999888777')
            ->assertJsonMissing(['access_token']);
    }
}
