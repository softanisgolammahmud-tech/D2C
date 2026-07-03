<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Merchant\Models\Merchant;
use App\Domain\Platform\Actions\CreateMerchantAction;
use App\Domain\Platform\Actions\SetMerchantStatusAction;
use App\Domain\Platform\Repositories\MerchantAccountRepository;
use App\Enums\MerchantStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Platform\StoreMerchantRequest;
use App\Http\Resources\PlatformMerchantResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantController extends Controller
{
    public function __construct(
        private readonly MerchantAccountRepository $merchantAccountRepository,
        private readonly CreateMerchantAction $createMerchantAction,
        private readonly SetMerchantStatusAction $setMerchantStatusAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Merchant::class);

        $merchants = $this->merchantAccountRepository->paginate(
            $request->only(['status', 'search']),
            (int) $request->get('per_page', 15),
        );

        return ApiResponse::success([
            'merchants' => PlatformMerchantResource::collection($merchants),
            'meta' => [
                'current_page' => $merchants->currentPage(),
                'last_page' => $merchants->lastPage(),
                'per_page' => $merchants->perPage(),
                'total' => $merchants->total(),
            ],
        ]);
    }

    public function store(StoreMerchantRequest $request): JsonResponse
    {
        $merchant = $this->createMerchantAction->execute($request->validated());

        $this->activityLogWriter->write(
            $request,
            'platform.merchant.create',
            $request->user(),
            $merchant->id,
            $merchant,
            ['slug' => $merchant->slug, 'plan_id' => $request->validated('plan_id')],
        );

        return ApiResponse::success(
            new PlatformMerchantResource($merchant),
            'Merchant created',
            201,
        );
    }

    public function show(Request $request, Merchant $merchant): JsonResponse
    {
        $this->authorize('view', $merchant);

        $detail = $this->merchantAccountRepository->findWithDetail($merchant->id);

        return ApiResponse::success([
            'merchant' => new PlatformMerchantResource($detail),
            'usage' => $this->merchantAccountRepository->usageCounts($merchant->id),
        ]);
    }

    public function suspend(Request $request, Merchant $merchant): JsonResponse
    {
        return $this->setStatus($request, $merchant, MerchantStatus::Suspended, 'platform.merchant.suspend');
    }

    public function activate(Request $request, Merchant $merchant): JsonResponse
    {
        return $this->setStatus($request, $merchant, MerchantStatus::Active, 'platform.merchant.activate');
    }

    private function setStatus(Request $request, Merchant $merchant, MerchantStatus $status, string $action): JsonResponse
    {
        $this->authorize('update', $merchant);

        $previous = $merchant->status?->value;
        $updated = $this->setMerchantStatusAction->execute($merchant, $status);

        $this->activityLogWriter->write(
            $request,
            $action,
            $request->user(),
            $merchant->id,
            $updated,
            ['from' => $previous, 'to' => $status->value],
        );

        return ApiResponse::success(new PlatformMerchantResource($updated), 'Merchant status updated');
    }
}
