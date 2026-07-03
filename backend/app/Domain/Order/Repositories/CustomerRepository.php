<?php

declare(strict_types=1);

namespace App\Domain\Order\Repositories;

use App\Domain\Order\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerRepository
{
    /** @return LengthAwarePaginator<int, Customer> */
    public function paginateForMerchant(int $merchantId, int $perPage = 15): LengthAwarePaginator
    {
        return Customer::query()
            ->where('merchant_id', $merchantId)
            ->withCount('orders')
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForMerchant(int $merchantId, int $customerId): Customer
    {
        return Customer::query()
            ->where('merchant_id', $merchantId)
            ->whereKey($customerId)
            ->withCount('orders')
            ->firstOrFail();
    }
}
