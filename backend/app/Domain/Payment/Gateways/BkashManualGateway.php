<?php

declare(strict_types=1);

namespace App\Domain\Payment\Gateways;

use App\Domain\Order\Models\Order;
use App\Domain\Payment\Contracts\PaymentGatewayAdapter;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Support\PaymentInitiation;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Support\Arr;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Manual bKash "send money" flow: the customer pays to the merchant's bKash
 * number and submits the TrxID with the order. The merchant verifies or
 * rejects the payment from the admin panel.
 */
class BkashManualGateway implements PaymentGatewayAdapter
{
    public const PROVIDER = 'bkash';

    public function method(): PaymentMethod
    {
        return PaymentMethod::BkashManual;
    }

    /**
     * @param  array<string, mixed>  $paymentInput
     */
    public function initiate(Order $order, array $paymentInput): PaymentInitiation
    {
        $trxId = strtoupper(trim((string) Arr::get($paymentInput, 'bkash_trx_id', '')));
        $senderNumber = trim((string) Arr::get($paymentInput, 'bkash_sender_number', ''));

        if ($trxId === '') {
            throw new HttpException(422, 'A bKash transaction ID is required for bKash payments.');
        }

        $idempotencyKey = PaymentMethod::BkashManual->value.':'.$order->merchant_id.':'.$trxId;

        $alreadySubmitted = Payment::query()
            ->where('idempotency_key', $idempotencyKey)
            ->exists();

        if ($alreadySubmitted) {
            throw new HttpException(422, 'This bKash transaction ID has already been submitted.');
        }

        $payment = Payment::query()->create([
            'merchant_id' => $order->merchant_id,
            'store_id' => $order->store_id,
            'order_id' => $order->id,
            'provider' => self::PROVIDER,
            'method' => PaymentMethod::BkashManual,
            'status' => PaymentStatus::PendingVerification,
            'amount_minor' => $order->total_minor,
            'currency' => $order->currency,
            'transaction_id' => $trxId,
            'reference' => $senderNumber !== '' ? $senderNumber : null,
            'idempotency_key' => $idempotencyKey,
        ]);

        return new PaymentInitiation($payment);
    }
}
