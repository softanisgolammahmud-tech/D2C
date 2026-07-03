<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Security\Models\ActivityLog;
use App\Enums\MerchantStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StoreStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantOrderManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $merchantUserA;

    private Merchant $merchantA;

    private Merchant $merchantB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchantA = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'email' => 'a@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $this->merchantB = Merchant::query()->create([
            'name' => 'Merchant B',
            'slug' => 'merchant-b',
            'email' => 'b@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $this->merchantUserA = User::query()->create([
            'name' => 'User A',
            'email' => 'user-a@test.local',
            'password' => Hash::make('password'),
            'user_type' => UserType::Merchant,
        ]);
        $this->merchantUserA->merchants()->attach($this->merchantA->id, ['is_owner' => true]);
    }

    public function test_merchant_can_list_only_own_orders(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $this->createOrderForMerchant($this->merchantA, 'Rahim');
        $this->createOrderForMerchant($this->merchantB, 'Karim');

        $this->getJson('/api/v1/merchant/orders', [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonCount(1, 'data.orders')
            ->assertJsonPath('data.orders.0.customer.name', 'Rahim');
    }

    public function test_merchant_cannot_view_other_merchant_order(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $foreign = $this->createOrderForMerchant($this->merchantB, 'Karim');

        $this->getJson("/api/v1/merchant/orders/{$foreign->id}", [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertNotFound();
    }

    public function test_merchant_can_update_order_status_with_valid_transition(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $order = $this->createOrderForMerchant($this->merchantA, 'Rahim');

        $this->patchJson("/api/v1/merchant/orders/{$order->id}/status", [
            'status' => 'confirmed',
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonPath('data.status', 'confirmed');

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'merchant.order.status.change',
            'actor_id' => $this->merchantUserA->id,
            'merchant_id' => $this->merchantA->id,
            'subject_type' => (new Order())->getMorphClass(),
            'subject_id' => $order->id,
        ]);

        /** @var ActivityLog $activityLog */
        $activityLog = ActivityLog::query()
            ->where('action', 'merchant.order.status.change')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame('pending', $activityLog->metadata['from'] ?? null);
        $this->assertSame('confirmed', $activityLog->metadata['to'] ?? null);
    }

    public function test_merchant_cannot_do_invalid_status_transition(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $order = $this->createOrderForMerchant($this->merchantA, 'Rahim');

        $this->patchJson("/api/v1/merchant/orders/{$order->id}/status", [
            'status' => 'delivered',
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertStatus(422);
    }

    private function createOrderForMerchant(Merchant $merchant, string $customerName): Order
    {
        $store = Store::query()->create([
            'merchant_id' => $merchant->id,
            'name' => "{$merchant->name} Store",
            'slug' => "{$merchant->slug}-store",
            'status' => StoreStatus::Active,
        ]);

        $customer = Customer::query()->create([
            'merchant_id' => $merchant->id,
            'name' => $customerName,
            'phone' => '01710000000',
            'address_line' => 'Dhaka',
            'country' => 'BD',
        ]);

        return Order::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::Cod,
            'source' => OrderSource::LandingCod,
            'subtotal_minor' => 10000,
            'shipping_minor' => 0,
            'discount_minor' => 0,
            'total_minor' => 10000,
            'currency' => 'BDT',
        ]);
    }
}
