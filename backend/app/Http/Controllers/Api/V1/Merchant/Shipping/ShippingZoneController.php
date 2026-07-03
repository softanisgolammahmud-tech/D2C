<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant\Shipping;

use App\Domain\Shipping\Actions\CreateShippingZoneAction;
use App\Domain\Shipping\Actions\UpdateShippingZoneAction;
use App\Domain\Shipping\Models\ShippingZone;
use App\Domain\Shipping\Repositories\ShippingZoneRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Shipping\StoreShippingZoneRequest;
use App\Http\Requests\Merchant\Shipping\UpdateShippingZoneRequest;
use App\Http\Resources\ShippingZoneResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingZoneController extends Controller
{
    public function __construct(
        private readonly ShippingZoneRepository $shippingZoneRepository,
        private readonly CreateShippingZoneAction $createShippingZoneAction,
        private readonly UpdateShippingZoneAction $updateShippingZoneAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', ShippingZone::class);

        $zones = $this->shippingZoneRepository->listForMerchant(MerchantContext::id($request));

        return ApiResponse::success([
            'zones' => ShippingZoneResource::collection($zones),
        ]);
    }

    public function store(StoreShippingZoneRequest $request): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $zone = $this->createShippingZoneAction->execute($merchantId, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'merchant.shipping_zone.create',
            $request->user(),
            $merchantId,
            $zone,
            ['name' => $zone->name],
        );

        return ApiResponse::success(new ShippingZoneResource($zone), 'Shipping zone created', 201);
    }

    public function show(Request $request, ShippingZone $shippingZone): JsonResponse
    {
        $this->authorize('view', $shippingZone);

        $zone = $this->shippingZoneRepository->findForMerchant(
            MerchantContext::id($request),
            $shippingZone->id,
        );

        return ApiResponse::success(new ShippingZoneResource($zone));
    }

    public function update(UpdateShippingZoneRequest $request, ShippingZone $shippingZone): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $zone = $this->shippingZoneRepository->findForMerchant($merchantId, $shippingZone->id);
        $updated = $this->updateShippingZoneAction->execute($zone, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'merchant.shipping_zone.update',
            $request->user(),
            $merchantId,
            $updated,
            ['name' => $updated->name],
        );

        return ApiResponse::success(new ShippingZoneResource($updated), 'Shipping zone updated');
    }

    public function destroy(Request $request, ShippingZone $shippingZone): JsonResponse
    {
        $this->authorize('delete', $shippingZone);

        $merchantId = MerchantContext::id($request);
        $zone = $this->shippingZoneRepository->findForMerchant($merchantId, $shippingZone->id);

        $this->activityLogWriter->write(
            $request,
            'merchant.shipping_zone.delete',
            $request->user(),
            $merchantId,
            $zone,
            ['name' => $zone->name],
        );

        $zone->delete();

        return ApiResponse::success(null, 'Shipping zone deleted');
    }
}
