<?php

declare(strict_types=1);

namespace Tests\Feature\Merchant;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Order\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_returns_kpis(): void
    {
        $merchant = Merchant::query()->create(['name' => 'A', 'slug' => 'dash-a', 'status' => 'active']);
        $user = User::query()->create([
            'name' => 'Owner', 'email' => 'owner@test.local',
            'password' => Hash::make('password'), 'user_type' => UserType::Merchant,
        ]);
        $user->merchants()->attach($merchant->id, ['is_owner' => true, 'role' => 'merchant_owner']);

        $store = $merchant->stores()->create(['name' => 'S', 'slug' => 's', 'status' => 'active']);
        $customer = Customer::query()->create([
            'merchant_id' => $merchant->id, 'name' => 'C', 'phone' => '0171', 'address_line' => 'A',
        ]);

        Order::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::Cod,
            'source' => 'landing_cod',
            'subtotal_minor' => 10000,
            'shipping_minor' => 0,
            'discount_minor' => 0,
            'total_minor' => 10000,
            'currency' => 'BDT',
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/v1/merchant/dashboard', ['X-Merchant-Id' => $merchant->id])
            ->assertOk()
            ->assertJsonPath('data.orders_today.count', 1)
            ->assertJsonPath('data.pending_orders', 1)
            ->assertJsonCount(1, 'data.recent_orders');
    }
}
