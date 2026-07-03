<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant\Integration;

use App\Domain\Integration\Actions\UpsertPixelIntegrationAction;
use App\Domain\Integration\Models\MerchantIntegration;
use App\Domain\Integration\Repositories\MerchantIntegrationRepository;
use App\Enums\IntegrationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Integration\UpsertPixelIntegrationRequest;
use App\Http\Resources\PixelIntegrationResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PixelIntegrationController extends Controller
{
    public function __construct(
        private readonly MerchantIntegrationRepository $integrationRepository,
        private readonly UpsertPixelIntegrationAction $upsertPixelIntegrationAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MerchantIntegration::class);

        $integration = $this->integrationRepository->findForMerchant(
            MerchantContext::id($request),
            IntegrationType::Pixel,
        );

        if ($integration === null) {
            return ApiResponse::success([
                'pixel_id' => null,
                'has_access_token' => false,
                'is_enabled' => false,
            ]);
        }

        return ApiResponse::success(new PixelIntegrationResource($integration));
    }

    public function store(UpsertPixelIntegrationRequest $request): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $integration = $this->upsertPixelIntegrationAction->execute($merchantId, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'merchant.integration.pixel.update',
            $request->user(),
            $merchantId,
            $integration,
            ['is_enabled' => $integration->is_enabled],
        );

        return ApiResponse::success(new PixelIntegrationResource($integration), 'Pixel settings saved', 201);
    }

    public function update(UpsertPixelIntegrationRequest $request): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $integration = $this->upsertPixelIntegrationAction->execute($merchantId, $request->validated());

        $this->activityLogWriter->write(
            $request,
            'merchant.integration.pixel.update',
            $request->user(),
            $merchantId,
            $integration,
            ['is_enabled' => $integration->is_enabled],
        );

        return ApiResponse::success(new PixelIntegrationResource($integration), 'Pixel settings updated');
    }

    public function destroy(Request $request): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $integration = $this->integrationRepository->findForMerchant($merchantId, IntegrationType::Pixel);

        if ($integration !== null) {
            $this->authorize('delete', $integration);

            $this->activityLogWriter->write(
                $request,
                'merchant.integration.pixel.delete',
                $request->user(),
                $merchantId,
                $integration,
            );

            $integration->delete();
        }

        return ApiResponse::success(null, 'Pixel integration removed');
    }
}
