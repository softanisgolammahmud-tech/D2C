<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Domain\Dashboard\Actions\GetDashboardStatsAction;
use App\Domain\Order\Models\Order;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        private readonly GetDashboardStatsAction $getDashboardStatsAction,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $stats = $this->getDashboardStatsAction->execute(MerchantContext::id($request));

        return ApiResponse::success($stats);
    }
}
