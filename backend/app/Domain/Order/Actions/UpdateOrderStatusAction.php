<?php

declare(strict_types=1);

namespace App\Domain\Order\Actions;

use App\Domain\Order\Models\Order;
use App\Enums\OrderStatus;
use Symfony\Component\HttpKernel\Exception\HttpException;

class UpdateOrderStatusAction
{
    /** @var array<string, array<string>> */
    private array $allowedTransitions = [
        'pending' => ['pending_call', 'confirmed', 'cancelled'],
        'pending_call' => ['confirmed', 'cancelled'],
        'confirmed' => ['processing', 'cancelled'],
        'processing' => ['shipped'],
        'shipped' => ['delivered'],
        'delivered' => ['returned'],
    ];

    public function execute(Order $order, OrderStatus $nextStatus): Order
    {
        $current = $order->status->value;
        $next = $nextStatus->value;

        if ($current === $next) {
            return $order;
        }

        $allowed = $this->allowedTransitions[$current] ?? [];
        if (! in_array($next, $allowed, true)) {
            throw new HttpException(422, "Invalid status transition: {$current} -> {$next}");
        }

        $order->update(['status' => $nextStatus]);

        return $order->refresh();
    }
}
