<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Store;

use App\Domain\Merchant\Models\Store;
use App\Domain\Payment\Actions\CheckoutAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\StoreCheckoutRequest;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CheckoutAction $checkoutAction,
    ) {
    }

    public function store(StoreCheckoutRequest $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        $result = $this->checkoutAction->execute($store, $request->validated());

        return ApiResponse::success([
            'order' => new OrderResource($result->order),
            'payment' => $result->payment !== null ? new PaymentResource($result->payment) : null,
            'redirect_url' => $result->redirectUrl,
        ], 'Order placed successfully', 201);
    }
}
