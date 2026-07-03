<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Merchant;

use App\Domain\Analytics\Actions\GetAnalyticsSummaryAction;
use App\Domain\Order\Models\Order;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use App\Support\MerchantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function __construct(
        private readonly GetAnalyticsSummaryAction $getAnalyticsSummaryAction,
    ) {
    }

    public function summary(Request $request): JsonResponse
    {
        $this->authorize('viewAny', Order::class);

        $days = min(90, max(1, (int) $request->get('days', 30)));

        $summary = $this->getAnalyticsSummaryAction->execute(
            MerchantContext::id($request),
            $days,
        );

        return ApiResponse::success($summary);
    }
}
