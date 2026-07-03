<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Store;

use App\Domain\Merchant\Models\Store;
use App\Domain\Order\Actions\CreateCodOrderAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreCodOrderRequest;
use App\Http\Resources\OrderResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly CreateCodOrderAction $createCodOrderAction,
    ) {
    }

    public function storeCod(StoreCodOrderRequest $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        $order = $this->createCodOrderAction->execute(
            $store,
            $request->validated(),
        );

        return ApiResponse::success(
            new OrderResource($order),
            'Order placed successfully',
            201,
        );
    }
}
