<?php

declare(strict_types=1);

namespace App\Domain\Coupon\Services;

use App\Domain\Coupon\Models\Coupon;
use App\Domain\Coupon\Repositories\CouponRepository;
use App\Enums\CouponType;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CouponValidator
{
    public function __construct(
        private readonly CouponRepository $couponRepository,
    ) {
    }

    /**
     * @return array{coupon: Coupon, discount_minor: int}
     */
    public function validateAndCalculate(int $merchantId, string $code, int $subtotalMinor): array
    {
        $coupon = $this->couponRepository->findByCode($merchantId, $code);

        if ($coupon === null) {
            throw new HttpException(422, 'Invalid coupon code.');
        }

        if (! $coupon->is_active) {
            throw new HttpException(422, 'This coupon is not active.');
        }

        $now = now();

        if ($coupon->starts_at !== null && $coupon->starts_at->isFuture()) {
            throw new HttpException(422, 'This coupon is not yet valid.');
        }

        if ($coupon->ends_at !== null && $coupon->ends_at->isPast()) {
            throw new HttpException(422, 'This coupon has expired.');
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw new HttpException(422, 'This coupon has reached its usage limit.');
        }

        if ($subtotalMinor < $coupon->min_order_minor) {
            throw new HttpException(422, 'Order total does not meet the minimum for this coupon.');
        }

        $discountMinor = match ($coupon->type) {
            CouponType::Percent => (int) min(
                $subtotalMinor,
                (int) round($subtotalMinor * $coupon->value / 100),
            ),
            CouponType::Fixed => min($subtotalMinor, $coupon->value),
        };

        return [
            'coupon' => $coupon,
            'discount_minor' => $discountMinor,
        ];
    }
}
