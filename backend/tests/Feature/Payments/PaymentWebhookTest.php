<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Domain\Security\Models\ActivityLog;
use App\Enums\MerchantStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StoreStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const STORE_PASSWORD = 'testpass';

    private Order $order;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.sslcommerz.base_url' => 'https://ssl.test',
            'services.sslcommerz.store_id' => 'teststore',
            'services.sslcommerz.store_password' => self::STORE_PASSWORD,
            'services.sslcommerz.validate_via_api' => true,
        ]);

        $merchant = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'email' => 'a@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $store = Store::query()->create([
            'merchant_id' => $merchant->id,
            'name' => 'Store A',
            'slug' => 'store-a',
            'status' => StoreStatus::Active,
        ]);

        $customer = Customer::query()->create([
            'merchant_id' => $merchant->id,
            'name' => 'Rahim',
            'phone' => '01710000000',
            'address_line' => 'Dhaka',
            'country' => 'BD',
        ]);

        $this->order = Order::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'customer_id' => $customer->id,
            'status' => OrderStatus::Pending,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::SslCommerz,
            'source' => OrderSource::CartCheckout,
            'subtotal_minor' => 99800,
            'shipping_minor' => 0,
            'discount_minor' => 0,
            'total_minor' => 99800,
            'currency' => 'BDT',
        ]);

        $this->payment = Payment::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'order_id' => $this->order->id,
            'provider' => 'sslcommerz',
            'method' => PaymentMethod::SslCommerz,
            'status' => PaymentStatus::Pending,
            'amount_minor' => 99800,
            'currency' => 'BDT',
            'transaction_id' => 'D2C-1-ABCDEF1234',
            'idempotency_key' => 'sslcommerz:D2C-1-ABCDEF1234',
        ]);
    }

    public function test_ipn_with_invalid_signature_is_rejected_and_audited(): void
    {
        $payload = $this->ipnPayload('VALID');
        $payload['verify_sign'] = 'deadbeefdeadbeefdeadbeefdeadbeef';

        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $payload)
            ->assertStatus(401);

        $this->assertSame(PaymentStatus::Pending, $this->payment->refresh()->status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'webhook.payment.rejected',
        ]);
    }

    public function test_valid_ipn_marks_payment_paid_and_confirms_order(): void
    {
        $this->fakeValidationApi('VALID');

        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $this->ipnPayload('VALID'))
            ->assertOk();

        $this->payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $this->payment->status);
        $this->assertSame('VAL-123', $this->payment->reference);
        $this->assertIsArray($this->payment->gateway_payload);
        $this->assertArrayNotHasKey('verify_sign', $this->payment->gateway_payload);

        $this->order->refresh();
        $this->assertSame(PaymentStatus::Paid, $this->order->payment_status);
        $this->assertSame(OrderStatus::Confirmed, $this->order->status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'webhook.payment.processed',
            'subject_id' => $this->payment->id,
        ]);
    }

    public function test_duplicate_ipn_delivery_is_idempotent(): void
    {
        $this->fakeValidationApi('VALID');

        $payload = $this->ipnPayload('VALID');

        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $payload)->assertOk();

        $verifiedAt = $this->payment->refresh()->updated_at;

        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $payload)
            ->assertOk()
            ->assertJsonPath('message', 'Already processed');

        $this->assertSame(PaymentStatus::Paid, $this->payment->refresh()->status);
        $this->assertTrue($this->payment->updated_at?->equalTo($verifiedAt));

        $this->assertSame(1, ActivityLog::query()
            ->where('action', 'webhook.payment.processed')
            ->count());
    }

    public function test_failed_ipn_marks_payment_and_order_failed(): void
    {
        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $this->ipnPayload('FAILED'))
            ->assertOk();

        $this->assertSame(PaymentStatus::Failed, $this->payment->refresh()->status);
        $this->assertSame(PaymentStatus::Failed, $this->order->refresh()->payment_status);
        $this->assertSame(OrderStatus::Pending, $this->order->status);
    }

    public function test_ipn_with_amount_mismatch_is_rejected(): void
    {
        $this->fakeValidationApi('VALID');

        $payload = $this->ipnPayload('VALID', amount: '1.00');

        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $payload)
            ->assertStatus(401);

        $this->assertSame(PaymentStatus::Pending, $this->payment->refresh()->status);
    }

    public function test_ipn_failing_validation_api_is_rejected(): void
    {
        $this->fakeValidationApi('INVALID_TRANSACTION');

        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $this->ipnPayload('VALID'))
            ->assertStatus(401);

        $this->assertSame(PaymentStatus::Pending, $this->payment->refresh()->status);
    }

    public function test_unknown_provider_returns_404(): void
    {
        $this->postJson('/api/v1/webhooks/payments/stripe', [])->assertNotFound();
    }

    public function test_ipn_for_unknown_transaction_returns_404(): void
    {
        $payload = $this->ipnPayload('VALID', tranId: 'D2C-999-UNKNOWN');

        $this->postJson('/api/v1/webhooks/payments/sslcommerz', $payload)->assertNotFound();
    }

    private function fakeValidationApi(string $status): void
    {
        Http::fake([
            'https://ssl.test/validator/api/validationserverAPI.php*' => Http::response([
                'status' => $status,
            ]),
        ]);
    }

    /**
     * Build an IPN payload signed exactly the way SSLCommerz signs it:
     * md5 over the ksorted `verify_key` fields plus md5(store_passwd).
     *
     * @return array<string, string>
     */
    private function ipnPayload(string $status, ?string $tranId = null, string $amount = '998.00'): array
    {
        $fields = [
            'tran_id' => $tranId ?? 'D2C-1-ABCDEF1234',
            'val_id' => 'VAL-123',
            'status' => $status,
            'amount' => $amount,
            'currency' => 'BDT',
            'bank_tran_id' => 'BANK-1',
        ];

        $data = $fields;
        $data['store_passwd'] = md5(self::STORE_PASSWORD);
        ksort($data);

        $pairs = [];
        foreach ($data as $key => $value) {
            $pairs[] = $key.'='.$value;
        }

        $fields['verify_key'] = implode(',', array_keys($fields));
        $fields['verify_sign'] = md5(implode('&', $pairs));

        return $fields;
    }
}
