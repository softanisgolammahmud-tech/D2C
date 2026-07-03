<?php

declare(strict_types=1);

namespace Tests\Feature\Orders;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Order\Models\Customer;
use App\Enums\MerchantStatus;
use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MerchantCustomerTenantIsolationTest extends TestCase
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

    public function test_merchant_can_list_only_own_customers(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        Customer::query()->create([
            'merchant_id' => $this->merchantA->id,
            'name' => 'Rahim',
            'phone' => '01710000000',
        ]);

        Customer::query()->create([
            'merchant_id' => $this->merchantB->id,
            'name' => 'Karim',
            'phone' => '01710000001',
        ]);

        $this->getJson('/api/v1/merchant/customers', [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonCount(1, 'data.customers')
            ->assertJsonPath('data.customers.0.name', 'Rahim');
    }

    public function test_merchant_cannot_view_other_merchant_customer(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $foreign = Customer::query()->create([
            'merchant_id' => $this->merchantB->id,
            'name' => 'Karim',
            'phone' => '01710000001',
        ]);

        $this->getJson("/api/v1/merchant/customers/{$foreign->id}", [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertNotFound();
    }
}
