<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant\Funnel;

use App\Domain\Funnel\Models\FunnelPage;
use App\Domain\Funnel\Repositories\PageTemplateRepository;
use App\Http\Controllers\Controller;
use App\Http\Resources\PageTemplateResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class PageTemplateController extends Controller
{
    public function __construct(
        private readonly PageTemplateRepository $pageTemplateRepository,
    ) {
    }

    public function index(): JsonResponse
    {
        $this->authorize('viewAny', FunnelPage::class);

        return ApiResponse::success([
            'templates' => PageTemplateResource::collection(
                $this->pageTemplateRepository->allActive(),
            ),
        ]);
    }
}
