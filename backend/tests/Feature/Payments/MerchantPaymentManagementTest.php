<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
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

class MerchantPaymentManagementTest extends TestCase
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

    public function test_merchant_can_list_only_own_payments_and_filter_by_status(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $this->createBkashPayment($this->merchantA, 'TXA1');
        $paid = $this->createBkashPayment($this->merchantA, 'TXA2');
        $paid->update(['status' => PaymentStatus::Paid]);
        $this->createBkashPayment($this->merchantB, 'TXB1');

        $this->getJson('/api/v1/merchant/payments', [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonCount(2, 'data.payments');

        $this->getJson('/api/v1/merchant/payments?status=pending_verification', [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonCount(1, 'data.payments')
            ->assertJsonPath('data.payments.0.transaction_id', 'TXA1');
    }

    public function test_merchant_can_verify_bkash_payment_and_audit_log_is_written(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $payment = $this->createBkashPayment($this->merchantA, 'TXA1');

        $this->patchJson("/api/v1/merchant/payments/{$payment->id}/verify", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonPath('data.status', 'paid');

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame($this->merchantUserA->id, $payment->verified_by);
        $this->assertNotNull($payment->verified_at);

        $order = $payment->order;
        $this->assertNotNull($order);
        $this->assertSame(PaymentStatus::Paid, $order->refresh()->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $order->status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'merchant.payment.verify',
            'actor_id' => $this->merchantUserA->id,
            'merchant_id' => $this->merchantA->id,
            'subject_type' => (new Payment())->getMorphClass(),
            'subject_id' => $payment->id,
        ]);
    }

    public function test_merchant_can_reject_bkash_payment(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $payment = $this->createBkashPayment($this->merchantA, 'TXA1');

        $this->patchJson("/api/v1/merchant/payments/{$payment->id}/reject", [
            'note' => 'TrxID not found in bKash statement',
        ], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertOk()
            ->assertJsonPath('data.status', 'rejected');

        $this->assertSame(PaymentStatus::Failed, $payment->order?->refresh()->payment_status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'merchant.payment.reject',
            'subject_id' => $payment->id,
        ]);
    }

    public function test_merchant_cannot_verify_other_merchant_payment(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $foreign = $this->createBkashPayment($this->merchantB, 'TXB1');

        $this->patchJson("/api/v1/merchant/payments/{$foreign->id}/verify", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertNotFound();

        $this->assertSame(PaymentStatus::PendingVerification, $foreign->refresh()->status);
    }

    public function test_payment_not_awaiting_verification_cannot_be_verified(): void
    {
        Sanctum::actingAs($this->merchantUserA);

        $payment = $this->createBkashPayment($this->merchantA, 'TXA1');
        $payment->update(['status' => PaymentStatus::Paid]);

        $this->patchJson("/api/v1/merchant/payments/{$payment->id}/verify", [], [
            'X-Merchant-Id' => $this->merchantA->id,
        ])->assertStatus(422);
    }

    private function createBkashPayment(Merchant $merchant, string $trxId): Payment
    {
        $store = Store::query()->create([
            'merchant_id' => $merchant->id,
            'name' => "{$merchant->name} Store {$trxId}",
            'slug' => "{$merchant->slug}-store-".strtolower($trxId),
            'status' => StoreStatus::Active,
        ]);

        $customer = Customer::query()->create([
            'merchant_id' => $merchant->id,
            'name' => 'Rahim',
            'phone' => '01710000000',
            'address_line' => 'Dhaka',
            'country' => 'BD',
        ]);

        $order = Order::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::BkashManual,
            'source' => OrderSource::CartCheckout,
            'subtotal_minor' => 10000,
            'shipping_minor' => 0,
            'discount_minor' => 0,
            'total_minor' => 10000,
            'currency' => 'BDT',
        ]);

        return Payment::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'order_id' => $order->id,
            'provider' => 'bkash',
            'method' => PaymentMethod::BkashManual,
            'status' => PaymentStatus::PendingVerification,
            'amount_minor' => 10000,
            'currency' => 'BDT',
            'transaction_id' => $trxId,
            'reference' => '01712345678',
            'idempotency_key' => 'bkash_manual:'.$merchant->id.':'.$trxId,
        ]);
    }
}
