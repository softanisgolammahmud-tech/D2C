<?php

declare(strict_types=1);

namespace App\Domain\Payment\Actions;

use App\Domain\Order\Actions\UpdateOrderStatusAction;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class VerifyManualPaymentAction
{
    private const MANUAL_METHODS = [PaymentMethod::BkashManual, PaymentMethod::NagadManual];

    public function __construct(
        private readonly UpdateOrderStatusAction $updateOrderStatusAction,
    ) {
    }

    public function execute(Payment $payment, int $verifierUserId, bool $approve): Payment
    {
        if (! in_array($payment->method, self::MANUAL_METHODS, true)) {
            throw new HttpException(422, 'Only manual payments can be verified or rejected.');
        }

        if ($payment->status !== PaymentStatus::PendingVerification) {
            throw new HttpException(422, 'This payment is not awaiting verification.');
        }

        return DB::transaction(function () use ($payment, $verifierUserId, $approve): Payment {
            $payment->update([
                'status' => $approve ? PaymentStatus::Paid : PaymentStatus::Rejected,
                'verified_by' => $verifierUserId,
                'verified_at' => now(),
            ]);

            /** @var Order|null $order */
            $order = $payment->order;

            if ($order !== null) {
                $order->update([
                    'payment_status' => $approve ? PaymentStatus::Paid : PaymentStatus::Failed,
                ]);

                if ($approve && in_array($order->status, [OrderStatus::Pending, OrderStatus::PendingCall], true)) {
                    $this->updateOrderStatusAction->execute($order, OrderStatus::Confirmed);
                }
            }

            return $payment->refresh();
        });
    }
}
