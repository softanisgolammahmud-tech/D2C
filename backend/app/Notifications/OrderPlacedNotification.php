<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Domain\Order\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Order $order,
    ) {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing(['customer', 'items']);
        $customerName = $order->customer !== null ? $order->customer->name : 'Customer';
        $total = number_format($order->total_minor / 100, 2);

        $mail = (new MailMessage())
            ->subject('Order confirmation #'.$order->id)
            ->greeting('Hello '.$customerName)
            ->line('Thank you for your order. Here is a summary:')
            ->line('Order ID: '.$order->id)
            ->line('Total: '.$total.' '.$order->currency);

        foreach ($order->items as $item) {
            $mail->line($item->title.' x'.$item->quantity);
        }

        return $mail->line('We will contact you shortly regarding delivery.');
    }
}
