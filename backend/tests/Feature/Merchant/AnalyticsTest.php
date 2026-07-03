<?php

declare(strict_types=1);

namespace Tests\Feature\Merchant;

use App\Domain\Analytics\Models\StoreEvent;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Enums\MerchantStatus;
use App\Enums\StoreEventType;
use App\Enums\StoreStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_events_and_analytics_summary(): void
    {
        $merchant = Merchant::query()->create(['name' => 'A', 'slug' => 'analytics-a', 'status' => MerchantStatus::Active]);
        $store = Store::query()->create([
            'merchant_id' => $merchant->id, 'name' => 'S', 'slug' => 's', 'status' => StoreStatus::Active,
        ]);
        $store->domains()->create(['domain' => 'analytics.test', 'is_primary' => true, 'is_verified' => true]);

        $this->postJson('http://analytics.test/api/v1/store/events', [
            'event_type' => StoreEventType::PageView->value,
            'session_id' => 'sess-1',
            'page_slug' => 'hair-oil-offer',
        ])->assertCreated();

        StoreEvent::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'event_type' => StoreEventType::PageView,
            'session_id' => 'sess-2',
            'page_slug' => 'hair-oil-offer',
            'created_at' => now(),
        ]);

        $user = User::query()->create([
            'name' => 'Owner', 'email' => 'analytics@test.local',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $user->merchants()->attach($merchant->id, ['is_owner' => true, 'role' => 'merchant_owner']);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/merchant/analytics/summary?days=7', ['X-Merchant-Id' => $merchant->id])
            ->assertOk()
            ->assertJsonPath('data.page_views', 2)
            ->assertJsonPath('data.unique_sessions', 2);
    }
}
