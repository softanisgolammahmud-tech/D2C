<?php

declare(strict_types=1);

namespace App\Http\Requests\Merchant\Orders;

use App\Domain\Order\Models\Order;
use App\Enums\OrderStatus;
use App\Http\Requests\AppFormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        /** @var Order|null $order */
        $order = $this->route('order');

        return $order !== null && ($this->user()?->can('update', $order) ?? false);
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ];
    }
}
