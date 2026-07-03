<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant\Coupon;

use App\Domain\Coupon\Actions\CreateCouponAction;
use App\Domain\Coupon\Actions\UpdateCouponAction;
use App\Domain\Coupon\Models\Coupon;
use App\Domain\Coupon\Repositories\CouponRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Coupon\StoreCouponRequest;
use App\Http\Requests\Merchant\Coupon\UpdateCouponRequest;
use App\Http\Resources\CouponResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CouponController extends Controller
{
    public function __construct(
        private readonly CouponRepository $couponRepository,
        private readonly CreateCouponAction $createCouponAction,
        private readonly UpdateCouponAction $updateCouponAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Coupon::class);

        $coupons = $this->couponRepository->paginateForMerchant(
            MerchantContext::id($request),
            (int) $request->get('per_page', 15),
        );

        return ApiResponse::success([
            'coupons' => CouponResource::collection($coupons),
            'meta' => [
                'current_page' => $coupons->currentPage(),
                'last_page' => $coupons->lastPage(),
                'per_page' => $coupons->perPage(),
                'total' => $coupons->total(),
            ],
        ]);
    }

    public function store(StoreCouponRequest $request): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $coupon = $this->createCouponAction->execute($merchantId, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'merchant.coupon.create',
            $request->user(),
            $merchantId,
            $coupon,
            ['code' => $coupon->code],
        );

        return ApiResponse::success(new CouponResource($coupon), 'Coupon created', 201);
    }

    public function show(Request $request, Coupon $coupon): JsonResponse
    {
        $this->authorize('view', $coupon);

        $coupon = $this->couponRepository->findForMerchant(MerchantContext::id($request), $coupon->id);

        return ApiResponse::success(new CouponResource($coupon));
    }

    public function update(UpdateCouponRequest $request, Coupon $coupon): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $coupon = $this->couponRepository->findForMerchant($merchantId, $coupon->id);
        $updated = $this->updateCouponAction->execute($coupon, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'merchant.coupon.update',
            $request->user(),
            $merchantId,
            $updated,
            ['code' => $updated->code],
        );

        return ApiResponse::success(new CouponResource($updated), 'Coupon updated');
    }

    public function destroy(Request $request, Coupon $coupon): JsonResponse
    {
        $this->authorize('delete', $coupon);

        $merchantId = MerchantContext::id($request);
        $coupon = $this->couponRepository->findForMerchant($merchantId, $coupon->id);

        $this->activityLogWriter->write(
            $request,
            'merchant.coupon.delete',
            $request->user(),
            $merchantId,
            $coupon,
            ['code' => $coupon->code],
        );

        $coupon->delete();

        return ApiResponse::success(null, 'Coupon deleted');
    }
}
