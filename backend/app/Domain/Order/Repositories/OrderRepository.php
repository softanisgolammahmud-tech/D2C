<?php

declare(strict_types=1);

namespace App\Domain\Order\Repositories;

use App\Domain\Order\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class OrderRepository
{
    /** @return LengthAwarePaginator<int, Order> */
    public function paginateForMerchant(int $merchantId, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->where('merchant_id', $merchantId)
            ->with(['customer', 'items'])
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForMerchant(int $merchantId, int $orderId): Order
    {
        return Order::query()
            ->where('merchant_id', $merchantId)
            ->whereKey($orderId)
            ->with(['customer', 'items'])
            ->firstOrFail();
    }
}
