<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Customer;
use App\Domain\Order\Models\Order;
use App\Domain\Shipping\Models\Shipment;
use App\Enums\MerchantStatus;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ShipmentStatus;
use App\Enums\StoreStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class CourierWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'courier-secret';

    private Order $order;

    private Shipment $shipment;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.couriers.steadfast.webhook_secret' => self::SECRET]);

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
            'status' => OrderStatus::Processing,
            'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => PaymentMethod::Cod,
            'source' => OrderSource::LandingCod,
            'subtotal_minor' => 10000,
            'shipping_minor' => 0,
            'discount_minor' => 0,
            'total_minor' => 10000,
            'currency' => 'BDT',
        ]);

        $this->shipment = Shipment::query()->create([
            'merchant_id' => $merchant->id,
            'store_id' => $store->id,
            'order_id' => $this->order->id,
            'courier_provider' => 'steadfast',
            'tracking_code' => 'TRACK-001',
            'status' => ShipmentStatus::Pending,
        ]);
    }

    public function test_webhook_with_invalid_signature_is_rejected_and_audited(): void
    {
        $body = json_encode(['tracking_code' => 'TRACK-001', 'status' => 'picked_up']);
        assert(is_string($body));

        $this->call(
            'POST',
            '/api/v1/webhooks/couriers/steadfast',
            [],
            [],
            [],
            $this->headers('wrong-signature'),
            $body,
        )->assertStatus(401);

        $this->assertSame(ShipmentStatus::Pending, $this->shipment->refresh()->status);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'webhook.courier.rejected',
        ]);
    }

    public function test_webhook_without_configured_secret_is_rejected(): void
    {
        config(['services.couriers.pathao.webhook_secret' => null]);

        $body = json_encode(['tracking_code' => 'TRACK-001', 'status' => 'picked_up']);
        assert(is_string($body));

        $this->call(
            'POST',
            '/api/v1/webhooks/couriers/pathao',
            [],
            [],
            [],
            $this->headers(hash_hmac('sha256', $body, 'anything')),
            $body,
        )->assertStatus(401);
    }

    public function test_valid_pickup_event_updates_shipment_and_ships_order(): void
    {
        $this->sendSigned('steadfast', ['tracking_code' => 'TRACK-001', 'status' => 'picked_up'])
            ->assertOk();

        $this->assertSame(ShipmentStatus::PickedUp, $this->shipment->refresh()->status);
        $this->assertSame(OrderStatus::Shipped, $this->order->refresh()->status);
        $this->assertNotNull($this->shipment->raw_payload);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'webhook.courier.processed',
            'subject_id' => $this->shipment->id,
        ]);
    }

    public function test_delivered_event_marks_order_delivered(): void
    {
        $this->sendSigned('steadfast', ['tracking_code' => 'TRACK-001', 'status' => 'picked_up'])->assertOk();
        $this->sendSigned('steadfast', ['tracking_code' => 'TRACK-001', 'status' => 'delivered'])->assertOk();

        $this->assertSame(ShipmentStatus::Delivered, $this->shipment->refresh()->status);
        $this->assertSame(OrderStatus::Delivered, $this->order->refresh()->status);
    }

    public function test_duplicate_delivery_is_idempotent(): void
    {
        $this->sendSigned('steadfast', ['tracking_code' => 'TRACK-001', 'status' => 'picked_up'])->assertOk();

        $this->sendSigned('steadfast', ['tracking_code' => 'TRACK-001', 'status' => 'picked_up'])
            ->assertOk()
            ->assertJsonPath('message', 'Already processed');

        $this->assertSame(ShipmentStatus::PickedUp, $this->shipment->refresh()->status);
        $this->assertSame(OrderStatus::Shipped, $this->order->refresh()->status);
    }

    public function test_unknown_provider_returns_404(): void
    {
        $this->postJson('/api/v1/webhooks/couriers/unknown-courier', [])->assertNotFound();
    }

    public function test_unknown_tracking_code_returns_404(): void
    {
        $this->sendSigned('steadfast', ['tracking_code' => 'NOPE', 'status' => 'picked_up'])
            ->assertNotFound();
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function sendSigned(string $provider, array $payload): TestResponse
    {
        $body = json_encode($payload);
        assert(is_string($body));

        return $this->call(
            'POST',
            "/api/v1/webhooks/couriers/{$provider}",
            [],
            [],
            [],
            $this->headers(hash_hmac('sha256', $body, self::SECRET)),
            $body,
        );
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $signature): array
    {
        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        ];
    }
}
