<?php

declare(strict_types=1);

namespace App\Domain\Shipping\Actions;

use App\Domain\Order\Actions\UpdateOrderStatusAction;
use App\Domain\Order\Models\Order;
use App\Domain\Payment\Support\WebhookResult;
use App\Domain\Shipping\Models\Shipment;
use App\Enums\OrderStatus;
use App\Enums\ShipmentStatus;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ProcessCourierWebhookAction
{
    public function __construct(
        private readonly UpdateOrderStatusAction $updateOrderStatusAction,
    ) {
    }

    public function execute(string $provider, string $rawBody, ?string $signature): WebhookResult
    {
        $secret = (string) config("services.couriers.{$provider}.webhook_secret", '');

        if ($secret === '' || $signature === null || $signature === '') {
            return new WebhookResult(WebhookResult::INVALID_SIGNATURE, null, ['provider' => $provider]);
        }

        if (! hash_equals(hash_hmac('sha256', $rawBody, $secret), strtolower($signature))) {
            return new WebhookResult(WebhookResult::INVALID_SIGNATURE, null, ['provider' => $provider]);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($rawBody, true) ?: [];

        $trackingCode = (string) ($payload['tracking_code'] ?? '');
        $status = ShipmentStatus::tryFrom((string) ($payload['status'] ?? ''));

        if ($trackingCode === '' || $status === null) {
            return new WebhookResult(WebhookResult::UNSUPPORTED, null, [
                'provider' => $provider,
                'status' => (string) ($payload['status'] ?? ''),
            ]);
        }

        $shipment = Shipment::query()
            ->where('courier_provider', $provider)
            ->where('tracking_code', $trackingCode)
            ->with('order')
            ->first();

        if ($shipment === null) {
            return new WebhookResult(WebhookResult::UNKNOWN_SUBJECT, null, [
                'provider' => $provider,
                'tracking_code' => $trackingCode,
            ]);
        }

        // Idempotency: redelivering the same status is a no-op.
        if ($shipment->status === $status) {
            return new WebhookResult(WebhookResult::DUPLICATE, $shipment);
        }

        return DB::transaction(function () use ($shipment, $status, $payload): WebhookResult {
            $shipment->update([
                'status' => $status,
                'raw_payload' => $payload,
            ]);

            $this->syncOrderStatus($shipment->order, $status);

            return new WebhookResult(WebhookResult::PROCESSED, $shipment->refresh(), [
                'event' => $status->value,
            ]);
        });
    }

    private function syncOrderStatus(?Order $order, ShipmentStatus $status): void
    {
        // Courier shipment states that move the order forward.
        $target = match ($status) {
            ShipmentStatus::PickedUp, ShipmentStatus::InTransit => OrderStatus::Shipped,
            ShipmentStatus::Delivered => OrderStatus::Delivered,
            ShipmentStatus::Returned => OrderStatus::Returned,
            default => null,
        };

        if ($order === null || $target === null) {
            return;
        }

        try {
            $this->updateOrderStatusAction->execute($order, $target);
        } catch (HttpException) {
            // The order is not in a state this courier event can advance
            // (e.g. duplicate out-of-order events) — keep the shipment update.
        }
    }
}
