<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant\Funnel;

use App\Domain\Funnel\Actions\CreateFunnelPageAction;
use App\Domain\Funnel\Actions\PublishFunnelPageAction;
use App\Domain\Funnel\Actions\UpdateFunnelPageAction;
use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Funnel\Repositories\FunnelPageRepository;
use App\Domain\Merchant\Models\Store;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Funnel\PublishFunnelPageRequest;
use App\Http\Requests\Merchant\Funnel\StoreFunnelPageRequest;
use App\Http\Requests\Merchant\Funnel\UpdateFunnelPageRequest;
use App\Http\Resources\FunnelPageResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FunnelPageController extends Controller
{
    public function __construct(
        private readonly FunnelPageRepository $funnelPageRepository,
        private readonly CreateFunnelPageAction $createFunnelPageAction,
        private readonly UpdateFunnelPageAction $updateFunnelPageAction,
        private readonly PublishFunnelPageAction $publishFunnelPageAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', FunnelPage::class);

        $pages = $this->funnelPageRepository->paginateForMerchant(
            MerchantContext::id($request),
            $request->only(['status', 'store_id', 'search']),
            (int) $request->get('per_page', 15),
        );

        return ApiResponse::success([
            'pages' => FunnelPageResource::collection($pages),
            'meta' => [
                'current_page' => $pages->currentPage(),
                'last_page' => $pages->lastPage(),
                'per_page' => $pages->perPage(),
                'total' => $pages->total(),
            ],
        ]);
    }

    public function store(StoreFunnelPageRequest $request): JsonResponse
    {
        $merchantId = MerchantContext::id($request);

        $page = $this->createFunnelPageAction->execute(
            $merchantId,
            $this->resolveStoreId($request, $merchantId),
            $request->validated(),
        );

        return ApiResponse::success(
            new FunnelPageResource($page->load('store')),
            'Page created',
            201,
        );
    }

    public function show(Request $request, FunnelPage $funnelPage): JsonResponse
    {
        $this->authorize('view', $funnelPage);

        $page = $this->funnelPageRepository->findForMerchant(
            MerchantContext::id($request),
            $funnelPage->id,
        );

        return ApiResponse::success(new FunnelPageResource($page));
    }

    public function update(UpdateFunnelPageRequest $request, FunnelPage $funnelPage): JsonResponse
    {
        $page = $this->funnelPageRepository->findForMerchant(
            MerchantContext::id($request),
            $funnelPage->id,
        );

        $updated = $this->updateFunnelPageAction->execute($page, $request->validated());

        return ApiResponse::success(new FunnelPageResource($updated), 'Page updated');
    }

    public function destroy(Request $request, FunnelPage $funnelPage): JsonResponse
    {
        $this->authorize('delete', $funnelPage);

        $page = $this->funnelPageRepository->findForMerchant(
            MerchantContext::id($request),
            $funnelPage->id,
        );

        $page->delete();

        return ApiResponse::success(null, 'Page deleted');
    }

    public function publish(PublishFunnelPageRequest $request, FunnelPage $funnelPage): JsonResponse
    {
        $merchantId = MerchantContext::id($request);

        $page = $this->funnelPageRepository->findForMerchant($merchantId, $funnelPage->id);

        $published = $this->publishFunnelPageAction->execute($page, $request->user()?->id);

        $this->activityLogWriter->write(
            $request,
            'merchant.funnel_page.publish',
            $request->user(),
            $merchantId,
            $published,
            [
                'version' => $published->publishedVersion?->version,
                'slug' => $published->slug,
                'store_id' => $published->store_id,
            ],
        );

        return ApiResponse::success(new FunnelPageResource($published), 'Page published');
    }

    private function resolveStoreId(StoreFunnelPageRequest $request, int $merchantId): int
    {
        $storeId = (int) ($request->validated('store_id') ?? 0);

        if ($storeId > 0) {
            return $storeId;
        }

        $defaultStoreId = Store::query()
            ->where('merchant_id', $merchantId)
            ->value('id');

        abort_if($defaultStoreId === null, 422, 'Merchant has no store to attach the page to.');

        return (int) $defaultStoreId;
    }
}
