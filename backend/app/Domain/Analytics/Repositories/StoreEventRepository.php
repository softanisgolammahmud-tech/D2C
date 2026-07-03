<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Repositories;

use App\Domain\Analytics\Models\StoreEvent;
use App\Enums\StoreEventType;
use Illuminate\Support\Carbon;

class StoreEventRepository
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function record(array $data): StoreEvent
    {
        return StoreEvent::query()->create($data);
    }

    public function countPageViews(int $merchantId, Carbon $from, Carbon $to): int
    {
        return StoreEvent::query()
            ->where('merchant_id', $merchantId)
            ->where('event_type', StoreEventType::PageView)
            ->whereBetween('created_at', [$from, $to])
            ->count();
    }

    public function countUniqueSessions(int $merchantId, Carbon $from, Carbon $to): int
    {
        return (int) StoreEvent::query()
            ->where('merchant_id', $merchantId)
            ->whereBetween('created_at', [$from, $to])
            ->distinct('session_id')
            ->count('session_id');
    }
}
