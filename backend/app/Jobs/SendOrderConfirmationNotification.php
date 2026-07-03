<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Domain\Order\Models\Order;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

class SendOrderConfirmationNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $orderId,
        public int $merchantId,
    ) {
    }

    public function handle(): void
    {
        $order = Order::query()
            ->where('merchant_id', $this->merchantId)
            ->whereKey($this->orderId)
            ->with(['customer', 'items'])
            ->first();

        if ($order === null || $order->customer?->email === null) {
            return;
        }

        Notification::route('mail', $order->customer->email)
            ->notify(new OrderPlacedNotification($order));
    }
}
