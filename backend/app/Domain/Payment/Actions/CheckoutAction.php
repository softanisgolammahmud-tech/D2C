<?php

declare(strict_types=1);

namespace App\Domain\Payment\Actions;

use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Actions\CreateCodOrderAction;
use App\Domain\Payment\Exceptions\PaymentGatewayNotConfiguredException;
use App\Domain\Payment\Gateways\BkashManualGateway;
use App\Domain\Payment\Gateways\SslcommerzGateway;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Support\CheckoutResult;
use App\Enums\OrderSource;
use App\Enums\PaymentMethod;
use Illuminate\Support\Arr;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CheckoutAction
{
    public function __construct(
        private readonly CreateCodOrderAction $createOrderAction,
        private readonly SslcommerzGateway $sslcommerzGateway,
        private readonly BkashManualGateway $bkashManualGateway,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(Store $store, array $payload): CheckoutResult
    {
        $method = PaymentMethod::from((string) Arr::get($payload, 'payment.method', PaymentMethod::Cod->value));
        $source = OrderSource::from((string) Arr::get($payload, 'source', OrderSource::CartCheckout->value));

        // Fail before creating the order when the payment cannot possibly succeed.
        if ($method === PaymentMethod::SslCommerz && ! $this->sslcommerzGateway->isConfigured()) {
            throw new PaymentGatewayNotConfiguredException(SslcommerzGateway::PROVIDER);
        }

        if ($method === PaymentMethod::BkashManual) {
            $this->assertBkashTrxIdUnused($store->merchant_id, (string) Arr::get($payload, 'payment.bkash_trx_id', ''));
        }

        $order = $this->createOrderAction->execute($store, $payload, $method, $source);

        /** @var array<string, mixed> $paymentInput */
        $paymentInput = Arr::get($payload, 'payment', []);

        $initiation = match ($method) {
            PaymentMethod::SslCommerz => $this->sslcommerzGateway->initiate($order, $paymentInput),
            PaymentMethod::BkashManual => $this->bkashManualGateway->initiate($order, $paymentInput),
            default => null,
        };

        return new CheckoutResult(
            $order,
            $initiation?->payment,
            $initiation?->redirectUrl,
        );
    }

    private function assertBkashTrxIdUnused(int $merchantId, string $trxId): void
    {
        $idempotencyKey = PaymentMethod::BkashManual->value.':'.$merchantId.':'.strtoupper(trim($trxId));

        $alreadySubmitted = Payment::query()
            ->where('idempotency_key', $idempotencyKey)
            ->exists();

        if ($alreadySubmitted) {
            throw new HttpException(422, 'This bKash transaction ID has already been submitted.');
        }
    }
}
