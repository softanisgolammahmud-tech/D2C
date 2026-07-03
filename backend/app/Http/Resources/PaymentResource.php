<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Domain\Payment\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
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
            'order_id' => $this->order_id,
            'provider' => $this->provider,
            'method' => $this->method->value,
            'status' => $this->status->value,
            'amount_minor' => $this->amount_minor,
            'currency' => $this->currency,
            'transaction_id' => $this->transaction_id,
            'reference' => $this->reference,
            'verified_by' => $this->verified_by,
            'verified_at' => $this->verified_at?->toIso8601String(),
            'order' => new OrderResource($this->whenLoaded('order')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
