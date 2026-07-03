<?php

declare(strict_types=1);

namespace App\Domain\Payment\Repositories;

use App\Domain\Payment\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PaymentRepository
{
    /**
     * @return LengthAwarePaginator<int, Payment>
     */
    public function paginateForMerchant(
        int $merchantId,
        ?string $status = null,
        ?string $method = null,
        int $perPage = 15,
    ): LengthAwarePaginator {
        return Payment::query()
            ->where('merchant_id', $merchantId)
            ->when($status !== null && $status !== '', fn ($query) => $query->where('status', $status))
            ->when($method !== null && $method !== '', fn ($query) => $query->where('method', $method))
            ->with('order.customer')
            ->latest('id')
            ->paginate($perPage);
    }

    public function findForMerchant(int $merchantId, int $paymentId): Payment
    {
        return Payment::query()
            ->where('merchant_id', $merchantId)
            ->whereKey($paymentId)
            ->with('order.customer')
            ->firstOrFail();
    }
}
