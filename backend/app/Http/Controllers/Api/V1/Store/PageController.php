<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Store;

use App\Domain\Funnel\Repositories\FunnelPageRepository;
use App\Domain\Merchant\Models\Store;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function __construct(
        private readonly FunnelPageRepository $funnelPageRepository,
    ) {
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        $page = $this->funnelPageRepository->findPublishedForStore($store->id, $slug);

        return ApiResponse::success([
            'page' => [
                'slug' => $page->slug,
                'name' => $page->name,
                'page_type' => $page->page_type,
                'version' => $page->publishedVersion?->version,
                'published_at' => $page->publishedVersion?->published_at?->toIso8601String(),
            ],
            'schema' => $page->publishedVersion?->schema,
        ]);
    }
}
