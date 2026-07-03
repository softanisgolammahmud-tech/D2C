<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Store;

use App\Domain\Catalog\Repositories\ProductRepository;
use App\Domain\Merchant\Models\Store;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductRepository $productRepository,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        $products = $this->productRepository->activeForStorefront(
            $store->merchant_id,
            (int) $request->get('per_page', 20),
        );

        return ApiResponse::success([
            'products' => ProductResource::collection($products),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        $product = $this->productRepository->findBySlugForMerchant($store->merchant_id, $slug);

        if ($product->status !== \App\Enums\ProductStatus::Active) {
            abort(404);
        }

        return ApiResponse::success(new ProductResource($product));
    }
}
