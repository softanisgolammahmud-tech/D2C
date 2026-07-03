<?php

declare(strict_types=1);

namespace App\Domain\Payment\Gateways;

use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Contracts\PaymentGatewayAdapter;
use App\Domain\Payment\Exceptions\PaymentGatewayNotConfiguredException;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Support\PaymentInitiation;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SslcommerzGateway implements PaymentGatewayAdapter
{
    public const PROVIDER = 'sslcommerz';

    public function method(): PaymentMethod
    {
        return PaymentMethod::SslCommerz;
    }

    public function isConfigured(): bool
    {
        return $this->storeId() !== '' && $this->storePassword() !== '';
    }

    /**
     * @param  array<string, mixed>  $paymentInput
     */
    public function initiate(Order $order, array $paymentInput): PaymentInitiation
    {
        if (! $this->isConfigured()) {
            throw new PaymentGatewayNotConfiguredException(self::PROVIDER);
        }

        $transactionId = 'D2C-'.$order->id.'-'.Str::upper(Str::random(10));

        $payment = Payment::query()->create([
            'merchant_id' => $order->merchant_id,
            'store_id' => $order->store_id,
            'order_id' => $order->id,
            'provider' => self::PROVIDER,
            'method' => PaymentMethod::SslCommerz,
            'status' => PaymentStatus::Pending,
            'amount_minor' => $order->total_minor,
            'currency' => $order->currency,
            'transaction_id' => $transactionId,
            'idempotency_key' => self::PROVIDER.':'.$transactionId,
        ]);

        $redirectUrl = $this->createGatewaySession($order, $payment);

        return new PaymentInitiation($payment, $redirectUrl);
    }

    /**
     * Verify an IPN payload hash per the SSLCommerz spec: the fields listed in
     * `verify_key` plus the md5 of the store password, ksorted and md5-hashed,
     * must equal `verify_sign`.
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyIpnSignature(array $payload): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $verifySign = $payload['verify_sign'] ?? null;
        $verifyKey = $payload['verify_key'] ?? null;

        if (! is_string($verifySign) || $verifySign === '' || ! is_string($verifyKey) || $verifyKey === '') {
            return false;
        }

        $data = [];
        foreach (explode(',', $verifyKey) as $field) {
            if (! array_key_exists($field, $payload)) {
                return false;
            }
            $data[$field] = (string) $payload[$field];
        }

        $data['store_passwd'] = md5($this->storePassword());
        ksort($data);

        $pairs = [];
        foreach ($data as $key => $value) {
            $pairs[] = $key.'='.$value;
        }

        return hash_equals(md5(implode('&', $pairs)), strtolower($verifySign));
    }

    /**
     * Server-to-server confirmation of a transaction via the SSLCommerz
     * validation API. Skipped when disabled by config.
     */
    public function validateTransaction(string $valId): bool
    {
        if (! (bool) config('services.sslcommerz.validate_via_api', true)) {
            return true;
        }

        try {
            $response = Http::acceptJson()->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
                'val_id' => $valId,
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'format' => 'json',
                'v' => '1',
            ]);
        } catch (ConnectionException) {
            return false;
        }

        if (! $response->successful()) {
            return false;
        }

        $status = (string) $response->json('status', '');

        return in_array($status, ['VALID', 'VALIDATED'], true);
    }

    private function createGatewaySession(Order $order, Payment $payment): string
    {
        $customer = $order->customer;

        try {
            $response = Http::asForm()->post($this->baseUrl().'/gwprocess/v4/api.php', [
                'store_id' => $this->storeId(),
                'store_passwd' => $this->storePassword(),
                'total_amount' => number_format($order->total_minor / 100, 2, '.', ''),
                'currency' => $order->currency,
                'tran_id' => $payment->transaction_id,
                'success_url' => $this->storefrontUrl($order->store, 'success'),
                'fail_url' => $this->storefrontUrl($order->store, 'failed'),
                'cancel_url' => $this->storefrontUrl($order->store, 'cancelled'),
                'ipn_url' => rtrim((string) config('app.url'), '/').'/api/v1/webhooks/payments/'.self::PROVIDER,
                'shipping_method' => 'NO',
                'product_name' => 'Order #'.$order->id,
                'product_category' => 'ecommerce',
                'product_profile' => 'general',
                'cus_name' => (string) ($customer->name ?? 'Customer'),
                'cus_email' => (string) ($customer->email ?? 'customer@example.com'),
                'cus_add1' => (string) ($customer->address_line ?? ''),
                'cus_city' => (string) ($customer->city ?? ''),
                'cus_country' => 'Bangladesh',
                'cus_phone' => (string) ($customer->phone ?? ''),
            ]);
        } catch (ConnectionException) {
            $this->failInitiation($order, $payment, 'connection_failed');
        }

        $gatewayUrl = (string) $response->json('GatewayPageURL', '');

        if ((string) $response->json('status', '') !== 'SUCCESS' || $gatewayUrl === '') {
            $this->failInitiation($order, $payment, (string) $response->json('failedreason', 'session_rejected'));
        }

        return $gatewayUrl;
    }

    private function failInitiation(Order $order, Payment $payment, string $reason): never
    {
        $payment->update([
            'status' => PaymentStatus::Failed,
            'gateway_payload' => ['initiation_error' => $reason],
        ]);
        $order->update(['status' => OrderStatus::Cancelled]);

        throw new HttpException(502, 'Could not start the SSLCommerz payment session. Please try again.');
    }

    private function storefrontUrl(?Store $store, string $outcome): string
    {
        $domain = $store?->domains()->where('is_primary', true)->value('domain')
            ?? $store?->domains()->value('domain');

        $base = is_string($domain) && $domain !== ''
            ? 'https://'.$domain
            : rtrim((string) config('app.url'), '/');

        return $base.'/payment/result?outcome='.$outcome;
    }

    private function baseUrl(): string
    {
        return rtrim((string) config('services.sslcommerz.base_url', 'https://sandbox.sslcommerz.com'), '/');
    }

    private function storeId(): string
    {
        return (string) config('services.sslcommerz.store_id', '');
    }

    private function storePassword(): string
    {
        return (string) config('services.sslcommerz.store_password', '');
    }
}
