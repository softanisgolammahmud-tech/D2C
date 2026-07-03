<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant\Catalog;

use App\Domain\Catalog\Actions\AdjustVariantStockAction;
use App\Domain\Catalog\Actions\CreateProductAction;
use App\Domain\Catalog\Actions\UpdateProductAction;
use App\Domain\Catalog\Actions\UploadProductImageAction;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Catalog\Repositories\ProductRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Catalog\AdjustVariantStockRequest;
use App\Http\Requests\Merchant\Catalog\StoreProductRequest;
use App\Http\Requests\Merchant\Catalog\UpdateProductRequest;
use App\Http\Requests\Merchant\Catalog\UploadProductImageRequest;
use App\Http\Resources\ProductImageResource;
use App\Http\Resources\ProductResource;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly CreateProductAction $createProductAction,
        private readonly UpdateProductAction $updateProductAction,
        private readonly AdjustVariantStockAction $adjustVariantStockAction,
        private readonly UploadProductImageAction $uploadProductImageAction,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Product::class);

        $products = $this->productRepository->paginateForMerchant(
            MerchantContext::id($request),
            $request->only(['status', 'search', 'category_id']),
            (int) $request->get('per_page', 15),
        );

        return ApiResponse::success([
            'products' => ProductResource::collection($products),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
            ],
        ]);
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->createProductAction->execute(
            MerchantContext::id($request),
            $request->validated(),
        );

        return ApiResponse::success(
            new ProductResource($product),
            'Product created',
            201,
        );
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $this->authorize('view', $product);

        $product = $this->productRepository->findForMerchant(
            MerchantContext::id($request),
            $product->id,
        );

        return ApiResponse::success(new ProductResource($product));
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $product = $this->productRepository->findForMerchant(
            MerchantContext::id($request),
            $product->id,
        );

        $updated = $this->updateProductAction->execute($product, $request->validated());

        return ApiResponse::success(new ProductResource($updated), 'Product updated');
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $this->authorize('delete', $product);

        $product = $this->productRepository->findForMerchant(
            MerchantContext::id($request),
            $product->id,
        );

        $product->delete();

        return ApiResponse::success(null, 'Product deleted');
    }

    public function uploadImage(UploadProductImageRequest $request, Product $product): JsonResponse
    {
        $product = $this->productRepository->findForMerchant(
            MerchantContext::id($request),
            $product->id,
        );

        $image = $this->uploadProductImageAction->execute(
            $product,
            $request->file('image'),
            (bool) $request->boolean('is_primary'),
        );

        return ApiResponse::success(new ProductImageResource($image), 'Image uploaded', 201);
    }

    public function adjustStock(
        AdjustVariantStockRequest $request,
        Product $product,
        ProductVariant $variant,
    ): JsonResponse {
        $variant = $this->adjustVariantStockAction->execute(
            MerchantContext::id($request),
            $product->id,
            $variant->id,
            (int) $request->validated('stock_qty'),
        );

        return ApiResponse::success([
            'variant_id' => $variant->id,
            'stock_qty' => $variant->stock_qty,
        ], 'Stock updated');
    }
}
