<?php

declare(strict_types=1);

namespace App\Domain\Payment\Actions;

use App\Domain\Order\Actions\UpdateOrderStatusAction;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Gateways\SslcommerzGateway;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Support\WebhookResult;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\DB;

class ProcessSslcommerzIpnAction
{
    private const TERMINAL_STATUSES = [
        PaymentStatus::Paid,
        PaymentStatus::Failed,
        PaymentStatus::Cancelled,
        PaymentStatus::Refunded,
    ];

    public function __construct(
        private readonly SslcommerzGateway $gateway,
        private readonly UpdateOrderStatusAction $updateOrderStatusAction,
    ) {
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function execute(array $payload): WebhookResult
    {
        if (! $this->gateway->verifyIpnSignature($payload)) {
            return new WebhookResult(WebhookResult::INVALID_SIGNATURE, null, [
                'tran_id' => (string) ($payload['tran_id'] ?? ''),
            ]);
        }

        $transactionId = (string) ($payload['tran_id'] ?? '');

        $payment = Payment::query()
            ->where('provider', SslcommerzGateway::PROVIDER)
            ->where('transaction_id', $transactionId)
            ->with('order')
            ->first();

        if ($payment === null) {
            return new WebhookResult(WebhookResult::UNKNOWN_SUBJECT, null, ['tran_id' => $transactionId]);
        }

        // Idempotency: a transaction that already reached a terminal state is
        // never re-processed, no matter how often the IPN is redelivered.
        if (in_array($payment->status, self::TERMINAL_STATUSES, true)) {
            return new WebhookResult(WebhookResult::DUPLICATE, $payment);
        }

        $eventStatus = strtoupper((string) ($payload['status'] ?? ''));

        return match ($eventStatus) {
            'VALID', 'VALIDATED' => $this->markPaid($payment, $payload),
            'FAILED' => $this->markTerminal($payment, $payload, PaymentStatus::Failed, PaymentStatus::Failed),
            'CANCELLED' => $this->markTerminal($payment, $payload, PaymentStatus::Cancelled, null),
            default => new WebhookResult(WebhookResult::UNSUPPORTED, $payment, ['status' => $eventStatus]),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markPaid(Payment $payment, array $payload): WebhookResult
    {
        $valId = (string) ($payload['val_id'] ?? '');

        if (! $this->gateway->validateTransaction($valId)) {
            return new WebhookResult(WebhookResult::VALIDATION_FAILED, $payment, ['val_id' => $valId]);
        }

        $paidAmountMinor = (int) round(((float) ($payload['amount'] ?? 0)) * 100);
        $currency = (string) ($payload['currency'] ?? $payment->currency);

        if ($paidAmountMinor !== $payment->amount_minor || $currency !== $payment->currency) {
            return new WebhookResult(WebhookResult::VALIDATION_FAILED, $payment, [
                'reason' => 'amount_mismatch',
                'expected_minor' => $payment->amount_minor,
                'received_minor' => $paidAmountMinor,
            ]);
        }

        return DB::transaction(function () use ($payment, $payload, $valId): WebhookResult {
            $payment->update([
                'status' => PaymentStatus::Paid,
                'reference' => $valId !== '' ? $valId : null,
                'gateway_payload' => $this->sanitizePayload($payload),
            ]);

            /** @var Order|null $order */
            $order = $payment->order;

            if ($order !== null) {
                $order->update(['payment_status' => PaymentStatus::Paid]);

                if (in_array($order->status, [OrderStatus::Pending, OrderStatus::PendingCall], true)) {
                    $this->updateOrderStatusAction->execute($order, OrderStatus::Confirmed);
                }
            }

            return new WebhookResult(WebhookResult::PROCESSED, $payment->refresh(), ['event' => 'paid']);
        });
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function markTerminal(
        Payment $payment,
        array $payload,
        PaymentStatus $paymentStatus,
        ?PaymentStatus $orderPaymentStatus,
    ): WebhookResult {
        return DB::transaction(function () use ($payment, $payload, $paymentStatus, $orderPaymentStatus): WebhookResult {
            $payment->update([
                'status' => $paymentStatus,
                'gateway_payload' => $this->sanitizePayload($payload),
            ]);

            if ($orderPaymentStatus !== null) {
                $payment->order?->update(['payment_status' => $orderPaymentStatus]);
            }

            return new WebhookResult(WebhookResult::PROCESSED, $payment->refresh(), [
                'event' => $paymentStatus->value,
            ]);
        });
    }

    /**
     * Store the raw IPN for debugging without the signature material.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function sanitizePayload(array $payload): array
    {
        unset($payload['verify_sign'], $payload['verify_sign_sha2'], $payload['verify_key']);

        return $payload;
    }
}
