<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domain\Payment\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isMerchantUser();
    }

    public function view(User $user, Payment $payment): bool
    {
        return $this->belongsToMerchant($user, $payment->merchant_id);
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $this->belongsToMerchant($user, $payment->merchant_id);
    }

    private function belongsToMerchant(User $user, int $merchantId): bool
    {
        return $user->merchants()->where('merchants.id', $merchantId)->exists();
    }
}
