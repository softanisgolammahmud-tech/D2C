<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant\Catalog;

use App\Domain\Catalog\Actions\CreateCategoryAction;
use App\Domain\Catalog\Actions\UpdateCategoryAction;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Repositories\CategoryRepository;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Catalog\StoreCategoryRequest;
use App\Http\Requests\Merchant\Catalog\UpdateCategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
        private readonly CreateCategoryAction $createCategoryAction,
        private readonly UpdateCategoryAction $updateCategoryAction,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Category::class);

        $categories = $this->categoryRepository->listForMerchant(MerchantContext::id($request));

        return ApiResponse::success(CategoryResource::collection($categories));
    }

    public function store(StoreCategoryRequest $request): JsonResponse
    {
        $category = $this->createCategoryAction->execute(
            MerchantContext::id($request),
            $request->validated(),
        );

        return ApiResponse::success(
            new CategoryResource($category),
            'Category created',
            201,
        );
    }

    public function show(Request $request, Category $category): JsonResponse
    {
        $this->authorize('view', $category);

        $category = $this->categoryRepository->findForMerchant(
            MerchantContext::id($request),
            $category->id,
        );

        return ApiResponse::success(new CategoryResource($category));
    }

    public function update(UpdateCategoryRequest $request, Category $category): JsonResponse
    {
        $category = $this->categoryRepository->findForMerchant(
            MerchantContext::id($request),
            $category->id,
        );

        $updated = $this->updateCategoryAction->execute($category, $request->validated());

        return ApiResponse::success(new CategoryResource($updated), 'Category updated');
    }

    public function destroy(Request $request, Category $category): JsonResponse
    {
        $this->authorize('delete', $category);

        $category = $this->categoryRepository->findForMerchant(
            MerchantContext::id($request),
            $category->id,
        );

        $category->delete();

        return ApiResponse::success(null, 'Category deleted');
    }
}
