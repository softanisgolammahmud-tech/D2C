<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Order\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'merchant_id' => $this->merchant_id,
            'store_id' => $this->store_id,
            'status' => $this->status->value,
            'payment_status' => $this->payment_status->value,
            'payment_method' => $this->payment_method->value,
            'source' => $this->source->value,
            'subtotal_minor' => $this->subtotal_minor,
            'shipping_minor' => $this->shipping_minor,
            'discount_minor' => $this->discount_minor,
            'total_minor' => $this->total_minor,
            'currency' => $this->currency,
            'customer' => [
                'id' => $this->customer?->id,
                'name' => $this->customer?->name,
                'phone' => $this->customer?->phone,
                'email' => $this->customer?->email,
                'address_line' => $this->customer?->address_line,
                'area' => $this->customer?->area,
                'city' => $this->customer?->city,
                'country' => $this->customer?->country,
            ],
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
