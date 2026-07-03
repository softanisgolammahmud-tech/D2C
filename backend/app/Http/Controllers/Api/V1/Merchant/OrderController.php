<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Domain\Order\Actions\UpdateOrderStatusAction;
use App\Domain\Order\Models\Order;
use App\Domain\Order\Repositories\OrderRepository;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Merchant\Orders\UpdateOrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Support\ActivityLogWriter;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly UpdateOrderStatusAction $updateOrderStatusAction,
        private readonly ActivityLogWriter $activityLogWriter,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $orders = $this->orderRepository->paginateForMerchant(
            MerchantContext::id($request),
            (int) $request->get('per_page', 15),
        );

        return ApiResponse::success([
            'orders' => OrderResource::collection($orders),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorize('view', $order);

        $order = $this->orderRepository->findForMerchant(
            MerchantContext::id($request),
            $order->id,
        );

        return ApiResponse::success(new OrderResource($order));
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): JsonResponse
    {
        $merchantId = MerchantContext::id($request);
        $order = $this->orderRepository->findForMerchant(
            $merchantId,
            $order->id,
        );
        $fromStatus = $order->status->value;
        $toStatus = OrderStatus::from((string) $request->validated('status'));

        $updated = $this->updateOrderStatusAction->execute(
            $order,
            $toStatus,
        );

        $this->activityLogWriter->write(
            $request,
            'merchant.order.status.change',
            $request->user(),
            $merchantId,
            $updated,
            [
                'from' => $fromStatus,
                'to' => $updated->status->value,
            ],
        );

        return ApiResponse::success(new OrderResource($updated->load(['customer', 'items'])), 'Order status updated');
    }
}
