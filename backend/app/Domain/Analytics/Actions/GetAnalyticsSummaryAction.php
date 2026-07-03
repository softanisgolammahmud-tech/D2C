<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Actions;

use App\Domain\Analytics\Repositories\StoreEventRepository;
use App\Domain\Order\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Support\Carbon;

class GetAnalyticsSummaryAction
{
    public function __construct(
        private readonly StoreEventRepository $storeEventRepository,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(int $merchantId, int $days = 30): array
    {
        $from = Carbon::now()->subDays($days)->startOfDay();
        $to = Carbon::now()->endOfDay();

        $ordersQuery = Order::query()
            ->where('merchant_id', $merchantId)
            ->whereBetween('created_at', [$from, $to]);

        $ordersCount = (clone $ordersQuery)->count();
        $revenueMinor = (int) (clone $ordersQuery)
            ->whereNotIn('status', [OrderStatus::Cancelled->value])
            ->sum('total_minor');

        $pageViews = $this->storeEventRepository->countPageViews($merchantId, $from, $to);
        $uniqueSessions = $this->storeEventRepository->countUniqueSessions($merchantId, $from, $to);

        $conversionRate = $uniqueSessions > 0
            ? round($ordersCount / $uniqueSessions * 100, 2)
            : 0.0;

        $topLandingPages = Order::query()
            ->where('merchant_id', $merchantId)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotNull('attribution_snapshot')
            ->get()
            ->map(function (Order $order): ?string {
                $path = $order->attribution_snapshot['landing_path'] ?? null;

                return is_string($path) ? $path : null;
            })
            ->filter()
            ->countBy()
            ->sortDesc()
            ->take(5)
            ->map(fn (int $count, string $pageSlug): array => [
                'page_slug' => $pageSlug,
                'order_count' => $count,
            ])
            ->values()
            ->all();

        return [
            'period_days' => $days,
            'from' => $from->toIso8601String(),
            'to' => $to->toIso8601String(),
            'page_views' => $pageViews,
            'unique_sessions' => $uniqueSessions,
            'orders_count' => $ordersCount,
            'conversion_rate' => $conversionRate,
            'revenue_minor' => $revenueMinor,
            'top_landing_pages' => $topLandingPages,
        ];
    }
}
