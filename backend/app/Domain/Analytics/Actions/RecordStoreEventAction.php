<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Actions;

use App\Domain\Analytics\Models\StoreEvent;
use App\Domain\Merchant\Models\Store;
use App\Enums\StoreEventType;
use Illuminate\Support\Arr;

class RecordStoreEventAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(Store $store, array $data): StoreEvent
    {
        return StoreEvent::query()->create([
            'merchant_id' => $store->merchant_id,
            'store_id' => $store->id,
            'event_type' => StoreEventType::from((string) Arr::get($data, 'event_type')),
            'session_id' => (string) Arr::get($data, 'session_id'),
            'page_slug' => Arr::get($data, 'page_slug'),
            'product_id' => Arr::get($data, 'product_id'),
            'metadata' => Arr::get($data, 'metadata'),
            'created_at' => now(),
        ]);
    }
}
