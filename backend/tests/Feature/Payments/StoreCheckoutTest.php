<?php

declare(strict_types=1);

namespace Tests\Feature\Payments;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Merchant\Models\Merchant;
use App\Domain\Merchant\Models\Store;
use App\Enums\MerchantStatus;
use App\Enums\ProductStatus;
use App\Enums\StoreStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StoreCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Merchant $merchant;

    private Store $store;

    private Product $product;

    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->merchant = Merchant::query()->create([
            'name' => 'Merchant A',
            'slug' => 'merchant-a',
            'email' => 'a@merchant.test',
            'status' => MerchantStatus::Active,
        ]);

        $this->store = Store::query()->create([
            'merchant_id' => $this->merchant->id,
            'name' => 'Store A',
            'slug' => 'store-a',
            'status' => StoreStatus::Active,
        ]);

        $this->store->domains()->create([
            'domain' => 'store-a.test',
            'is_primary' => true,
            'is_verified' => true,
        ]);

        $this->product = Product::query()->create([
            'merchant_id' => $this->merchant->id,
            'title' => 'Hair Oil',
            'slug' => 'hair-oil',
            'status' => ProductStatus::Active,
            'price_minor' => 49900,
        ]);

        $this->variant = $this->product->variants()->create([
            'title' => '100ml',
            'price_minor' => 49900,
            'stock_qty' => 20,
            'is_default' => true,
        ]);
    }

    public function test_checkout_with_cod_places_order_without_payment_record(): void
    {
        $response = $this->postJson('http://store-a.test/api/v1/store/checkout', $this->checkoutPayload([
            'method' => 'cod',
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.order.status', 'pending')
            ->assertJsonPath('data.order.payment_method', 'cod')
            ->assertJsonPath('data.order.payment_status', 'unpaid')
            ->assertJsonPath('data.payment', null)
            ->assertJsonPath('data.redirect_url', null);

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_checkout_recalculates_totals_server_side(): void
    {
        $response = $this->postJson('http://store-a.test/api/v1/store/checkout', array_merge(
            $this->checkoutPayload(['method' => 'cod']),
            // Client-supplied totals must be ignored in favour of catalog prices.
            ['subtotal_minor' => 1, 'total_minor' => 1],
        ));

        $response->assertCreated()
            ->assertJsonPath('data.order.subtotal_minor', 99800)
            ->assertJsonPath('data.order.total_minor', 99800);
    }

    public function test_checkout_with_bkash_manual_creates_pending_verification_payment(): void
    {
        $response = $this->postJson('http://store-a.test/api/v1/store/checkout', $this->checkoutPayload([
            'method' => 'bkash_manual',
            'bkash_trx_id' => 'tx12345abc',
            'bkash_sender_number' => '01712345678',
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.order.payment_method', 'bkash_manual')
            ->assertJsonPath('data.payment.status', 'pending_verification')
            ->assertJsonPath('data.payment.provider', 'bkash')
            ->assertJsonPath('data.payment.transaction_id', 'TX12345ABC')
            ->assertJsonPath('data.payment.reference', '01712345678')
            ->assertJsonPath('data.redirect_url', null);

        $this->assertDatabaseHas('payments', [
            'merchant_id' => $this->merchant->id,
            'store_id' => $this->store->id,
            'transaction_id' => 'TX12345ABC',
            'status' => 'pending_verification',
            'amount_minor' => 99800,
        ]);
    }

    public function test_checkout_with_bkash_manual_requires_trx_id(): void
    {
        $this->postJson('http://store-a.test/api/v1/store/checkout', $this->checkoutPayload([
            'method' => 'bkash_manual',
        ]))->assertStatus(422)
            ->assertJsonValidationErrors(['payment.bkash_trx_id']);
    }

    public function test_checkout_rejects_duplicate_bkash_trx_id_for_same_merchant(): void
    {
        $payload = $this->checkoutPayload([
            'method' => 'bkash_manual',
            'bkash_trx_id' => 'TXDUPLICATE1',
            'bkash_sender_number' => '01712345678',
        ]);

        $this->postJson('http://store-a.test/api/v1/store/checkout', $payload)->assertCreated();

        $this->postJson('http://store-a.test/api/v1/store/checkout', $payload)->assertStatus(422);

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_checkout_with_sslcommerz_returns_gateway_redirect_url(): void
    {
        $this->configureSslcommerz();

        Http::fake([
            'https://ssl.test/gwprocess/v4/api.php' => Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => 'https://ssl.test/pay/session-1',
            ]),
        ]);

        $response = $this->postJson('http://store-a.test/api/v1/store/checkout', $this->checkoutPayload([
            'method' => 'sslcommerz',
        ]));

        $response->assertCreated()
            ->assertJsonPath('data.order.payment_method', 'sslcommerz')
            ->assertJsonPath('data.payment.status', 'pending')
            ->assertJsonPath('data.redirect_url', 'https://ssl.test/pay/session-1');

        $this->assertDatabaseHas('payments', [
            'provider' => 'sslcommerz',
            'status' => 'pending',
            'amount_minor' => 99800,
        ]);
    }

    public function test_checkout_with_sslcommerz_fails_clearly_when_not_configured(): void
    {
        config([
            'services.sslcommerz.store_id' => null,
            'services.sslcommerz.store_password' => null,
        ]);

        $this->postJson('http://store-a.test/api/v1/store/checkout', $this->checkoutPayload([
            'method' => 'sslcommerz',
        ]))->assertStatus(422)
            ->assertJsonPath('message', 'The sslcommerz payment gateway is not configured. Choose another payment method.');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_checkout_with_sslcommerz_cancels_order_when_session_creation_fails(): void
    {
        $this->configureSslcommerz();

        Http::fake([
            'https://ssl.test/gwprocess/v4/api.php' => Http::response([
                'status' => 'FAILED',
                'failedreason' => 'Invalid credentials',
            ]),
        ]);

        $this->postJson('http://store-a.test/api/v1/store/checkout', $this->checkoutPayload([
            'method' => 'sslcommerz',
        ]))->assertStatus(502);

        $this->assertDatabaseHas('orders', ['status' => 'cancelled']);
        $this->assertDatabaseHas('payments', ['status' => 'failed']);
    }

    private function configureSslcommerz(): void
    {
        config([
            'services.sslcommerz.base_url' => 'https://ssl.test',
            'services.sslcommerz.store_id' => 'teststore',
            'services.sslcommerz.store_password' => 'testpass',
        ]);
    }

    /**
     * @param  array<string, string>  $payment
     * @return array<string, mixed>
     */
    private function checkoutPayload(array $payment): array
    {
        return [
            'customer' => [
                'name' => 'Rahim',
                'phone' => '01710000000',
                'address_line' => 'House 1, Dhaka',
                'city' => 'Dhaka',
            ],
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'variant_id' => $this->variant->id,
                    'quantity' => 2,
                ],
            ],
            'payment' => $payment,
        ];
    }
}
