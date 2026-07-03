<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Store;

use App\Domain\Analytics\Actions\RecordStoreEventAction;
use App\Domain\Merchant\Models\Store;
use App\Http\Controllers\Controller;
use App\Http\Requests\Store\RecordStoreEventRequest;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class StoreEventController extends Controller
{
    public function __construct(
        private readonly RecordStoreEventAction $recordStoreEventAction,
    ) {
    }

    public function store(RecordStoreEventRequest $request): JsonResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('store');

        $event = $this->recordStoreEventAction->execute($store, $request->validated());

        return ApiResponse::success([
            'id' => $event->id,
            'event_type' => $event->event_type->value,
        ], 'Event recorded', 201);
    }
}
