<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Actions;

use App\Domain\Order\Models\Order;
use App\Enums\OrderStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GetDashboardStatsAction
{
    /**
     * @return array<string, mixed>
     */
    public function execute(int $merchantId): array
    {
        $now = Carbon::now();
        $todayStart = $now->copy()->startOfDay();
        $sevenDaysAgo = $now->copy()->subDays(7)->startOfDay();
        $thirtyDaysAgo = $now->copy()->subDays(30)->startOfDay();

        return [
            'orders_today' => $this->orderStats($merchantId, $todayStart, $now),
            'orders_7d' => $this->orderStats($merchantId, $sevenDaysAgo, $now),
            'orders_30d' => $this->orderStats($merchantId, $thirtyDaysAgo, $now),
            'pending_orders' => Order::query()
                ->where('merchant_id', $merchantId)
                ->whereIn('status', [OrderStatus::Pending->value, OrderStatus::PendingCall->value])
                ->count(),
            'top_products' => $this->topProducts($merchantId, $thirtyDaysAgo, $now),
            'recent_orders' => $this->recentOrders($merchantId),
        ];
    }

    /**
     * @return array{count: int, revenue_minor: int}
     */
    private function orderStats(int $merchantId, Carbon $from, Carbon $to): array
    {
        $query = Order::query()
            ->where('merchant_id', $merchantId)
            ->whereBetween('created_at', [$from, $to])
            ->whereNotIn('status', [OrderStatus::Cancelled->value]);

        return [
            'count' => (clone $query)->count(),
            'revenue_minor' => (int) (clone $query)->sum('total_minor'),
        ];
    }

    /**
     * @return list<array{product_id: int, title: string, order_count: int}>
     */
    private function topProducts(int $merchantId, Carbon $from, Carbon $to, int $limit = 5): array
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.merchant_id', $merchantId)
            ->whereBetween('orders.created_at', [$from, $to])
            ->whereNotIn('orders.status', [OrderStatus::Cancelled->value])
            ->select('order_items.product_id', 'order_items.title', DB::raw('COUNT(*) as order_count'))
            ->groupBy('order_items.product_id', 'order_items.title')
            ->orderByDesc('order_count')
            ->limit($limit)
            ->get()
            ->map(fn (object $row): array => [
                'product_id' => (int) $row->product_id,
                'title' => (string) $row->title,
                'order_count' => (int) $row->order_count,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function recentOrders(int $merchantId, int $limit = 5): array
    {
        return Order::query()
            ->where('merchant_id', $merchantId)
            ->with('customer')
            ->latest('id')
            ->limit($limit)
            ->get()
            ->map(fn (Order $order): array => [
                'id' => $order->id,
                'status' => $order->status->value,
                'total_minor' => $order->total_minor,
                'customer_name' => $order->customer?->name,
                'created_at' => $order->created_at?->toIso8601String(),
            ])
            ->all();
    }
}
